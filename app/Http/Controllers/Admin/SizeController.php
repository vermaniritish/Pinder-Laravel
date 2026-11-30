<?php

/**
 * Pages Class
 *
 * @package    PagesController 
 * @version    Release: 1.0.0
 * @since      Class available since Release 1.0.0
 */


namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\Admin\Permissions;
use App\Models\Admin\Admins;
use Illuminate\Validation\Rule;
use App\Libraries\FileSystem;
use App\Http\Controllers\Admin\AppController;
use App\Models\Admin\Colours;
use App\Models\Admin\Orders;
use App\Models\Admin\Settings;
use App\Models\Admin\Sizes;
use App\Models\Admin\StaffDocuments;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Intervention\Image\Size;

class SizeController extends AppController
{
	function __construct()
	{
		parent::__construct();
	}

    function index(Request $request, $slug = null)
    {
    	if(!Permissions::hasPermission('sizes', 'update'))
    	{
    		$request->session()->flash('error', 'Permission denied.');
    		return redirect()->route('admin.dashboard');
    	}

		$male = Sizes::where('type','Male')->select(['type','id','size_title','from_cm','to_cm','chest','waist','hip','length', 'vat'])->orderBy('sort_order', 'asc')->get();
		$female = Sizes::where('type','Female')->select(['type','id','size_title','from_cm','to_cm','chest','waist','hip','length', 'vat'])->orderBy('sort_order', 'asc')->get();
		$unisex = Sizes::where('type','Unisex')->select(['type','id','size_title','from_cm','to_cm','chest','waist','hip','length', 'vat'])->orderBy('sort_order', 'asc')->get();
		$kids = Sizes::where('type','Kids')->select(['type','id','size_title','from_cm','to_cm','chest','waist','hip','length', 'vat'])->orderBy('sort_order', 'asc')->get();
    	$where = [];
		$filters = $this->filters($request);
		return view(
			"admin/sizes/index", 
			[
				'male' => $male,
				'female' => $female,
				'unisex' => $unisex,
				'kids' => $kids,
				'admins' => $filters['admins'],
				'slug' => $slug ? $slug : 'men'
			]
		);
    }

    function filters(Request $request)
    {
		$admins = [];
		$adminIds = Sizes::distinct()->whereNotNull('created_by')->pluck('created_by')->toArray();
		if($adminIds)
		{
	    	$admins = Admins::getAll(
	    		[
	    			'admins.id',
	    			'admins.first_name',
	    			'admins.last_name',
	    			'admins.status',
	    		],
	    		[
	    			'admins.id in ('.implode(',', $adminIds).')'
	    		],
	    		'concat(admins.first_name, admins.last_name) desc'
	    	);
	    }
    	return [
	    	'admins' => $admins
    	];
    }

    function add(Request $request)
    {
    	if(!Permissions::hasPermission('sizes', 'update'))
    	{
    		$request->session()->flash('error', 'Permission denied.');
    		return redirect()->route('admin.dashboard');
    	}
    	if($request->isMethod('post'))
    	{
			$data = $request->toArray();
    		unset($data['_token']);
			if (!empty($data)) {
				$validator = Validator::make($request->all(), [
					'type' => ['required', Rule::in(['Male','Female','Unisex', 'Kids'])],
					'mens' => ['required', 'array', 'min:1'],
					'mens.*.size_title' => ['required', 'string', 'max:255'],
					'mens.*.from_cm' => ['nullable', 'numeric', 'min:0'],
					'mens.*.to_cm' => ['nullable', 'numeric', 'min:0'],
					'mens.*.chest' => ['nullable', 'numeric', 'min:0'],
					'mens.*.waist' => ['nullable', 'numeric', 'min:0'],
					'mens.*.hip' => ['nullable', 'numeric', 'min:0'],
					'mens.*.length' => ['nullable', 'numeric', 'min:0'],
					'mens.*.vat' => ['nullable', 'in:0,1'],
				]);
				if(!$validator->fails())
				{
					$mens = array_values($request->input('mens', []));
					$saved = 0;
					try {
						DB::transaction(function () use ($mens, $data, &$saved) {
							foreach($mens as $k => $item) {
								if(trim((string) ($item['size_title'] ?? '')) === '') {
									continue;
								}
								$sizeId = null;
								if(isset($item['id']) && $item['id']) {
									$sizeId = Sizes::select(['id'])
										->where('id', $item['id'])
										->where('type', $data['type'])
										->limit(1)
										->pluck('id')
										->first();
								}
								// $item['type'] = $data['type'];
								// $item['sort_order'] = $k;
								// $result = $sizeId
								// 	? Sizes::modify($sizeId, $item)
								// 	: Sizes::create($item);
								// if(!$result) {
								// 	throw new \RuntimeException('A size row could not be saved.');
								// }
								// $saved++;
								$item['type'] = $data['type'];
$item['sort_order'] = $k;

if ($sizeId) {
    $result = Sizes::modify($sizeId, $item);
} else {
    // Create explicitly so mass-assignment settings don't silently
    // discard the submitted fields.
    $size = new Sizes();

    $size->type = $data['type'];
    $size->size_title = trim($item['size_title']);
    $size->from_cm = $item['from_cm'] ?? null;
    $size->to_cm = $item['to_cm'] ?? null;
    $size->chest = $item['chest'] ?? null;
    $size->waist = $item['waist'] ?? null;
    $size->hip = $item['hip'] ?? null;
    $size->length = $item['length'] ?? null;
    $size->vat = $item['vat'] ?? 0;
    $size->sort_order = $k;

    $result = $size->save();
}

if (!$result) {
    throw new \RuntimeException('A size row could not be saved.');
}

$saved++;
							}
						});
					} catch (\Throwable $exception) {
						Log::error('Failed to save size chart', [
							'type' => $data['type'] ?? null,
							'error' => $exception->getMessage(),
						]);
						$request->session()->flash('error', 'Size could not be saved. Please try again.');
						return redirect()->back()->withInput();
					}

					if($saved === 0) {
						$request->session()->flash('error', 'No valid size rows could be saved.');
						return redirect()->back()->withInput();
					}

					$request->session()->flash('success', $saved . ' size row(s) saved successfully.');
					return redirect()->back();
				}
				else
				{
					$request->session()->flash('error', 'Please provide valid inputs.');
					return redirect()->back()->withErrors($validator)->withInput();
				}
			}
			else {
				$request->session()->flash('error', 'Please provide valid inputs.');
				return redirect()->back()->withErrors(['mens' => 'Data is empty.'])->withInput();
			}
		}

	    return view("admin/sizes/add", [
	    		]);
    }

    function delete(Request $request, $id)
    {
    	if(!Permissions::hasPermission('sizes', 'delete'))
    	{
    		$request->session()->flash('error', 'Permission denied.');
    		return redirect()->route('admin.dashboard');
    	}

    	$admin = Sizes::find($id);
    	if($admin->delete())
    	{
    		$request->session()->flash('success', 'Staff deleted successfully.');
    		return redirect()->route('admin.size');
    	}
    	else
    	{
    		$request->session()->flash('error', 'Staff could not be delete.');
    		return redirect()->route('admin.size');
    	}
    }

}
