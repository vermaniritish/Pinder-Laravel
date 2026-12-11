<?php

namespace App\Http\Controllers\Admin\Products;

use App\Http\Controllers\Admin\AppController;
use App\Models\Admin\Permissions;
use App\Models\Admin\ProductTag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class ProductTagsController extends AppController
{
    function __construct()
    {
        parent::__construct();
    }

    function index(Request $request)
    {
        if (!Permissions::hasPermission('products', 'listing')) {
            $request->session()->flash('error', 'Permission denied.');
            return redirect()->route('admin.dashboard');
        }

        $listing = ProductTag::query();

        if ($request->get('search')) {
            $listing->where('name', 'LIKE', '%' . trim($request->get('search')) . '%');
        }

        $sort = $request->get('sort');
        $direction = $request->get('direction') === 'desc' ? 'desc' : 'asc';
        $sortFields = [
            'product_tags.id',
            'product_tags.name',
            'product_tags.created_at',
            'product_tags.updated_at',
        ];
        $listing->orderBy(in_array($sort, $sortFields) ? $sort : 'product_tags.id', $direction);

        $listing = $listing->paginate(20)->appends($request->query());

        if ($request->ajax()) {
            $html = view('admin/products/tags/listingLoop', [
                'listing' => $listing,
            ])->render();

            return Response()->json([
                'status' => 'success',
                'html' => $html,
                'page' => $listing->currentPage(),
                'counter' => $listing->perPage(),
                'count' => $listing->total(),
                'pagination_counter' => $listing->currentPage() * $listing->perPage(),
            ], 200);
        }

        return view('admin/products/tags/index', [
            'listing' => $listing,
        ]);
    }

    function add(Request $request)
    {
        if (!Permissions::hasPermission('products', 'create')) {
            $request->session()->flash('error', 'Permission denied.');
            return redirect()->route('admin.dashboard');
        }

        if ($request->isMethod('post')) {
            $validator = Validator::make($request->all(), [
                'name' => [
                    'required',
                    'string',
                    'max:20',
                    Rule::unique('product_tags', 'name'),
                ],
            ]);

            if ($validator->fails()) {
                $request->session()->flash('error', 'Please provide valid inputs.');
                return redirect()->back()->withErrors($validator)->withInput();
            }

            ProductTag::create([
                'name' => trim($request->input('name')),
            ]);

            $request->session()->flash('success', 'Product tag created successfully.');
            return redirect()->route('admin.products.tags');
        }

        return view('admin/products/tags/add');
    }

    function edit(Request $request, $id)
    {
        if (!Permissions::hasPermission('products', 'update')) {
            $request->session()->flash('error', 'Permission denied.');
            return redirect()->route('admin.dashboard');
        }

        $tag = ProductTag::find($id);
        if (!$tag) {
            abort(404);
        }

        if ($request->isMethod('post')) {
            $validator = Validator::make($request->all(), [
                'name' => [
                    'required',
                    'string',
                    'max:20',
                    Rule::unique('product_tags', 'name')->ignore($tag->id),
                ],
            ]);

            if ($validator->fails()) {
                $request->session()->flash('error', 'Please provide valid inputs.');
                return redirect()->back()->withErrors($validator)->withInput();
            }

            $tag->name = trim($request->input('name'));
            $tag->save();

            $request->session()->flash('success', 'Product tag updated successfully.');
            return redirect()->route('admin.products.tags');
        }

        return view('admin/products/tags/edit', [
            'tag' => $tag,
        ]);
    }

    function delete(Request $request, $id)
    {
        if (!Permissions::hasPermission('products', 'delete')) {
            $request->session()->flash('error', 'Permission denied.');
            return redirect()->route('admin.dashboard');
        }

        $tag = ProductTag::find($id);
        if (!$tag) {
            abort(404);
        }

        ProductTag::removeReferences([$tag->id]);
        $tag->delete();

        $request->session()->flash('success', 'Product tag deleted successfully.');
        return redirect()->route('admin.products.tags');
    }

    function bulkActions(Request $request, $action)
    {
        if ($action !== 'delete' || !Permissions::hasPermission('products', 'delete')) {
            $request->session()->flash('error', 'Permission denied.');
            return redirect()->route('admin.dashboard');
        }

        $ids = $request->get('ids');
        if (!is_array($ids) || empty($ids)) {
            return Response()->json([
                'status' => 'error',
                'message' => 'Please select atleast one record.',
            ], 200);
        }

        $ids = array_map('intval', $ids);
        ProductTag::removeReferences($ids);
        $deleted = ProductTag::whereIn('id', $ids)->delete();
        $message = $deleted . ' records has been deleted.';

        $request->session()->flash('success', $message);
        return Response()->json([
            'status' => 'success',
            'message' => $message,
        ], 200);
    }
}
