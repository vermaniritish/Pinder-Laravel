<?php

namespace Tests\Feature;

use App\Models\Admin\AdminAuth;
use App\Models\Admin\Users;
use App\Services\OrderAccess;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Needs a migrated MySQL database. Everything is rolled back.
 */
class OrderSecurityTest extends TestCase
{
    use DatabaseTransactions;

    private function user($email, array $values = [])
    {
        return Users::find(DB::table('users')->insertGetId(array_merge([
            'first_name' => 'Test', 'last_name' => 'User', 'email' => $email, 'password' => 'x', 'status' => 1, 'verified_at' => now(), 'created' => now(),
        ], $values)));
    }

    private function order()
    {
        return DB::table('orders')->insertGetId([
            'prefix_id' => 'PSW-9900001', 'customer_email' => 'owner@example.test', 'status' => 'shipped',
            'shipment_tracking' => 'TRACK1', 'total_amount' => 10, 'created' => now(),
        ]);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob(storage_path('app/orders/Order-*PSW-9900001.pdf')));
        parent::tearDown();
    }

    public function test_invoice_opens_only_for_owner_staff_or_signed_link()
    {
        $id = $this->order();
        $this->get('/e-invoice/PSW-9900001')->assertRedirect('/login');
        $this->get("/e-invoice/$id")->assertRedirect('/login');
        $this->withSession(['user' => $this->user('other@example.test')])->get('/e-invoice/PSW-9900001')->assertNotFound();
        $this->get('/my-orders/PSW-9900001')->assertNotFound();

        $this->flushSession();
        $signed = OrderAccess::signedInvoiceUrl('PSW-9900001');
        $this->get($signed)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get(str_replace('9900001', '9900002', $signed))->assertRedirect('/login');
        $this->travel(31)->days();
        $this->get($signed)->assertRedirect('/login');
        $this->travelBack();

        $this->withSession(['user' => $this->user('owner@example.test')])->get('/e-invoice/PSW-9900001')->assertOk();
        $this->flushSession();
        $this->actingAs(AdminAuth::firstOrFail(), 'admin')->get("/e-invoice/$id")->assertOk();
        $this->assertFileDoesNotExist(public_path('uploads/orders/Order-PSW-9900001.pdf'));
    }

    public function test_staff_routes_need_staff_login()
    {
        $id = $this->order();
        foreach (["/orders/dpd-shipment/$id", '/shipment/label?sn=1', "/merged-pdfs?ids=$id", "/e-invoice/checklist/$id", "/e-invoice/return/policy/$id"] as $url) {
            $this->get($url)->assertRedirect(route('admin.login'));
        }
        $this->postJson("/api/orders/$id/ship")->assertStatus(401);
    }

    public function test_staff_link_from_the_shop_system_opens_only_its_own_path()
    {
        $id = $this->order();
        DB::statement('CREATE TEMPORARY TABLE staff_access_tokens (token_hash CHAR(64) PRIMARY KEY, admin_id INT, expires_at INT UNSIGNED)');
        $link = function ($path, $seconds = 300) {
            $token = bin2hex(random_bytes(32));
            DB::table('staff_access_tokens')->insert([
                'token_hash' => hash('sha256', "$token|$path"), 'admin_id' => 1, 'expires_at' => DB::raw("UNIX_TIMESTAMP() + $seconds"),
            ]);

            return $path . (str_contains($path, '?') ? '&' : '?') . "staff_token=$token";
        };

        foreach (["/e-invoice/$id", "/e-invoice/checklist/$id", "/e-invoice/return/policy/$id"] as $path) {
            $this->get($link($path))->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->get($link($path, -10))->assertStatus(302);
        }

        $this->get(str_replace("/$id", '/' . ($id + 1), $link("/e-invoice/$id")))->assertRedirect('/login');
        $merged = $link("/merged-pdfs?ids=$id");
        $this->get(str_replace("ids=$id", "ids=$id,1", $merged))->assertRedirect(route('admin.login'));
        $this->get(str_replace('&staff', '&ids=1&staff', $merged))->assertRedirect(route('admin.login'));
        $this->postJson(str_replace("ship", 'ship2', $link("/api/orders/$id/ship")))->assertStatus(404);
        $this->postJson($link('/api/orders/0/ship'))->assertStatus(200);
    }

    public function test_merged_pdfs_creates_missing_order_pdfs()
    {
        $id = $this->order();
        $this->partialMock(\App\Services\PdfMergeService::class, function ($mock) {
            // qpdf itself is not needed here, only the files handed to it
            $mock->shouldReceive('merge')->once()->andReturnUsing(function ($paths) {
                $this->assertCount(3, $paths);
                foreach ($paths as $path) {
                    $this->assertFileExists($path);
                }

                return $paths[0];
            });
        });

        $this->actingAs(AdminAuth::firstOrFail(), 'admin')->get("/merged-pdfs?ids=$id")->assertOk()->assertDownload();
    }

    public function test_reset_token_can_not_be_a_wildcard()
    {
        $this->user('reset@example.test', ['token' => 'zzz-real-token']);
        DB::table('admins')->limit(1)->update(['token' => 'zzz-admin-token']);
        foreach (['/auth/recover-password/', '/auth/otp-verify/', '/admin/recover-password/'] as $url) {
            $this->get($url . '%25')->assertNotFound();
            $this->get($url . 'zzz%25')->assertNotFound();
        }
        $this->get('/auth/recover-password/zzz-real-token')->assertOk();
        $this->get('/admin/recover-password/zzz-admin-token')->assertOk();
        $this->postJson('/api/auth/recover-password/%25', ['password' => 'Abcdef1!', 'confirm_password' => 'Abcdef1!'])->assertStatus(400);
    }

    public function test_profile_form_can_not_change_protected_fields()
    {
        $user = $this->user('owner@example.test');
        $this->withSession(['user' => $user])->post('/edit-account', [
            'first_name' => 'New', 'last_name' => 'Name', 'wallet' => 999, 'email' => 'victim@example.test', 'password' => 'hacked',
        ]);
        $fresh = DB::table('users')->find($user->id);
        $this->assertSame(['New', 'owner@example.test', 'x'], [$fresh->first_name, $fresh->email, $fresh->password]);
        $this->assertNotEquals(999, $fresh->wallet);
    }

    public function test_track_order_needs_both_details()
    {
        $this->order();
        $this->withSession(['user' => $this->user('other@example.test')]);
        $this->get('/track-order?orderid=PSW-9900001&email=wrong@example.test')->assertOk()->assertDontSee('TRACK1');
        $this->get('/track-order?orderid=%25&email=%25')->assertDontSee('TRACK1');
        $this->get('/track-order?orderid=PSW-9900001&email=owner@example.test')->assertSee('TRACK1');
    }
}
