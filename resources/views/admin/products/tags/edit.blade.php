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
					<a href="<?php echo route('admin.products.tags') ?>" class="btn btn-neutral"><i class="ni ni-bold-left"></i> Back</a>
				</div>
			</div>
		</div>
	</div>
</div>
<div class="container-fluid mt--6">
	<div class="row">
		<div class="col-xl-12 order-xl-1">
			<div class="card">
				@include('admin.partials.flash_messages')
				<div class="card-header">
					<h3 class="mb-0">Edit Product Tag</h3>
				</div>
				<div class="card-body">
					<form method="post" action="<?php echo route('admin.products.tags.edit', ['id' => $tag->id]) ?>" class="form-validation">
						{{ @csrf_field() }}
						<div class="form-group">
							<label class="form-control-label" for="name">Name</label>
							<input type="text" id="name" class="form-control" name="name" required maxlength="20" placeholder="Tag name" value="{{ old('name', $tag->name) }}">
							@error('name')
								<small class="text-danger">{{ $message }}</small>
							@enderror
						</div>
						<button type="submit" class="btn btn-sm py-2 px-3 btn-primary float-right">
							<i class="fa fa-save"></i> Submit
						</button>
					</form>
				</div>
			</div>
		</div>
	</div>
</div>
@endsection
