<?php

namespace App\Services;

use App\Models\Admin\AdminAuth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Staff access: an admin login here, or a short-lived link from the shop order system.
 */
class StaffAccess
{
    public static function allowed(Request $request)
    {
        return AdminAuth::getLoginId() || self::hasToken($request);
    }

    /**
     * The shop system writes the token (backend/src/staffAccess in Pinder-Shop, which also
     * creates the table). It is valid for one exact path and query, and comes last in the link.
     */
    public static function hasToken(Request $request)
    {
        if (!preg_match('/^(.+)[?&]staff_token=([a-f0-9]{64})$/D', $request->getRequestUri(), $match)) {
            return false;
        }

        try {
            return DB::table('staff_access_tokens')
                ->where('token_hash', hash('sha256', $match[2] . '|' . $match[1]))
                ->whereRaw('expires_at > UNIX_TIMESTAMP()')
                ->exists();
        } catch (\Illuminate\Database\QueryException $e) {
            report($e);
            return false;
        }
    }
}
