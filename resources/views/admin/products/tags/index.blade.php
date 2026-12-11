@extends('layouts.adminlayout')
@section('content')
<div class="header bg-primary pb-6">
	<div class="container-fluid">
		<div class="header-body">
			<div class="row align-items-center py-4">
				<div class="col-lg-6 col-7">
					<h6 class="h2 text-white d-inline-block mb-0">Manage Product Tags</h6>
				</div>
				<div class="col-lg-6 col-5 text-right">
					<?php if(Permissions::hasPermission('products', 'create')): ?>
					<a href="<?php echo route('admin.products.tags.add') ?>" class="btn btn-neutral"><i class="fas fa-plus"></i> New</a>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>
</div>
<div class="container-fluid mt--6">
	<div class="row">
		<div class="col">
			<div class="card listing-block">
				@include('admin.partials.flash_messages')
				<div class="card-header border-0">
					<div class="heading">
						<h3 class="mb-0">Here Is Your Product Tags!</h3>
					</div>
					<div class="actions">
						<div class="input-group input-group-alternative input-group-merge">
							<div class="input-group-prepend">
								<span class="input-group-text"><i class="fas fa-search"></i></span>
							</div>
							<input class="form-control listing-search" placeholder="Search" type="text" value="<?php echo request()->get('search', '') ?>">
						</div>
						<?php if(Permissions::hasPermission('products', 'delete')): ?>
						<div class="dropdown" data-toggle="tooltip" data-title="Bulk Actions">
							<a class="btn btn-sm btn-icon-only text-warning" href="#" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
								<i class="fas fa-ellipsis-v"></i>
							</a>
							<div class="dropdown-menu dropdown-menu-right dropdown-menu-arrow">
								<a href="javascript:void(0);" class="dropdown-item text-danger" onclick="bulk_actions('<?php echo route('admin.products.tags.bulkActions', ['action' => 'delete']) ?>', 'delete');">
									<i class="fas fa-times text-danger"></i>
									<span class="status text-danger">Delete</span>
								</a>
							</div>
						</div>
						<?php endif; ?>
					</div>
				</div>
				<div class="table-responsive">
					<table class="table align-items-center table-flush listing-table">
						<thead class="thead-light">
							<tr>
								<th width="5%" class="checkbox-th">
									<div class="custom-control custom-checkbox">
										<input type="checkbox" class="custom-control-input mark_all" id="mark_all">
										<label class="custom-control-label" for="mark_all"></label>
									</div>
								</th>
								<th class="sort" width="10%">Id
									<i class="fas fa-sort" data-field="product_tags.id"></i>
								</th>
								<th class="sort" width="25%">Name
									<i class="fas fa-sort" data-field="product_tags.name"></i>
								</th>
								<th class="sort" width="25%">Created At
									<i class="fas fa-sort" data-field="product_tags.created_at"></i>
								</th>
								<th class="sort" width="25%">Updated At
									<i class="fas fa-sort" data-field="product_tags.updated_at"></i>
								</th>
								<th width="10%">Actions</th>
							</tr>
						</thead>
						<tbody class="list">
							<?php if(!empty($listing->items())): ?>
								@include('admin.products.tags.listingLoop')
							<?php else: ?>
								<tr><td colspan="6">No records found!</td></tr>
							<?php endif; ?>
						</tbody>
						<tfoot>
							<tr>
								<th colspan="6">
									@include('admin.partials.pagination', ['pagination' => $listing])
								</th>
							</tr>
						</tfoot>
					</table>
				</div>
			</div>
		</div>
	</div>
</div>
@endsection
