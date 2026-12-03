@extends('layouts.adminlayout')
@section('content')
	<div class="header bg-primary pb-6">
		<div class="container-fluid">
			<div class="header-body">
				<div class="row align-items-center py-4">
					<div class="col-lg-6 col-7">
						<h6 class="h2 text-white d-inline-block mb-0">Product Uniform Price Report</h6>
					</div>
					<div class="col-lg-6 col-5 text-right">
						<a href="{{ route('admin.uniforms') }}" class="btn btn-neutral"><i class="ni ni-bold-left"></i> Back to Uniforms</a>
					</div>
				</div>
			</div>
		</div>
	</div>

	<div class="container-fluid mt--6">
		<div class="row">
			<div class="col">
				<div class="card">
					<div class="card-header border-0">
						<h3 class="mb-0">Select a product to view its created uniforms and prices</h3>
					</div>
					<div class="card-body">
						<form method="get" action="{{ route('admin.uniforms.productPriceReport') }}" class="form-inline">
							<div class="form-group mr-3 mb-2" style="min-width: 320px;">
								<label class="sr-only" for="product_id">Product</label>
								<select class="form-control" id="product_id" name="product_id" required>
									<option value="">Select product</option>
									@foreach($products as $product)
										<option value="{{ $product->id }}" {{ $selectedProduct && $selectedProduct->id == $product->id ? 'selected' : '' }}>
											{{ $product->title }} — {{ $product->sku_number }}
										</option>
									@endforeach
								</select>
							</div>
							<button type="submit" class="btn btn-primary mb-2">View Report</button>
						</form>
					</div>
				</div>

				@if($selectedProduct)
					<div class="card">
						<div class="card-header">
							<h3 class="mb-0">{{ $selectedProduct->title }} ({{ $selectedProduct->sku_number }})</h3>
							<p class="text-muted mb-0">Product price: {{ _currency($selectedProduct->price) }}</p>
						</div>
						<div class="table-responsive">
							<table class="table table-flush">
								<thead class="thead-light">
									<tr>
										<th>School</th>
										<th>Uniform</th>
										<th>SKU</th>
										<th>Uniform Price</th>
										<th>Sizes and Prices</th>
									</tr>
								</thead>
								<tbody>
									@forelse($uniforms as $uniform)
										<tr>
											<td>{{ $uniform->school_name ?: '—' }}</td>
											<td>{{ $uniform->title }}</td>
											<td>{{ $uniform->sku_number }}</td>
											<td>{{ _currency($uniform->price) }}</td>
											<td>
												@php($sizes = $sizesByUniform->get($uniform->id, collect()))
												@if($sizes->isNotEmpty())
													<table class="table table-sm mb-0">
														<thead>
															<tr>
																<th>Color</th>
																<th>Size</th>
																<th>Length</th>
																<th>Price</th>
																<th>Sale Price</th>
															</tr>
														</thead>
														<tbody>
															@foreach($sizes as $size)
																<tr>
																	<td>{{ $size->color ?: '—' }}</td>
																	<td>{{ $size->size_title }}</td>
																	<td>{{ $size->length ?: '—' }}</td>
																	<td>{{ _currency($size->price) }}</td>
																	<td>{{ $size->sale_price ? _currency($size->sale_price) : '—' }}</td>
																</tr>
															@endforeach
														</tbody>
													</table>
												@else
													<span class="text-muted">No sizes configured</span>
												@endif
											</td>
										</tr>
									@empty
										<tr>
											<td colspan="5" class="text-center">No uniforms have been created from this product.</td>
										</tr>
									@endforelse
								</tbody>
							</table>
						</div>
					</div>
				@endif
			</div>
		</div>
	</div>
@endsection
