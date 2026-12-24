@extends('layouts.frontendlayout')
@push('meta')
<title>{{$school->meta_title}}</title>
<meta name="description" content="{{$school->meta_description}}">
<meta property="og:title" content="{{$school->meta_title}}">
<meta property="og:type" content="website">
@endpush
@section('content')

<div class="page-header breadcrumb-wrap">
    <div class="container">
        <div class="breadcrumb">
            <a href="{{url('/')}}" rel="nofollow">Home</a>
            <span></span> <strong>{{$school->name}}</strong>
        </div>
    </div>
</div>
<section class="mt-50 mb-50">
    <div class="container">
        <div class="row">
            <div class="col-lg-9" id="product-listing-vue">
                <div class="shop-product-fillter">
                    <div class="totall-product">
                        @if($school->logo)
                        <p> <img src="{{ url($school->logo) }}" alt="{{$school->name}}" style="height: 100px;" /></p>
                        @endif
                    </div>
                    <div class="sort-by-product-area">
                        @php $schoolNotice = trim(\App\Models\Admin\Settings::get('school_common_message')); @endphp
                        @if($schoolNotice)
                            <div class="text-brand">{!! $schoolNotice !!}</div>
                        @endif
                    </div>
                </div>
                {!! $school->message !!}
                <div class="row product-grid-3">
                    @include('frontend.products.product')
                </div>
                <div class="pagination-area mt-15 mb-sm-5 mb-lg-0" v-if="maxPages > 1">
                    <nav aria-label="Page navigation example">
                        <ul class="pagination justify-content-start">
                            <li v-if="page > 1" class="page-item"><a class="page-link" href="#" v-on:click="page > 1 ? paginateIt(page-1) : null"><i class="fi-rs-angle-double-small-left"></i></a></li>
                            <li :class="( i == page ? `page-item active` : 'page-item')" v-for="i in pagination"><a class="page-link" v-on:click="paginateIt(i)" href="#">@{{ i }}</a></li>
                            <li v-if="page < maxPages" class="page-item"><a class="page-link" v-on:click="page < maxPages ? paginateIt(page+1) : null" href="#"><i class="fi-rs-angle-double-small-right"></i></a></li>
                        </ul>
                    </nav>
                </div>
                @if($otherProducts->count() > 0)
                <div class="school-other-products mt-50" v-pre>
                    <h3 class="section-title style-1 mb-30">Other Products</h3>
                    <div class="row product-grid-3">
                        @foreach($otherProducts as $p)
                        <div class="col-lg-4 col-md-4 col-6 col-sm-6">
                            <div class="product-cart-wrap mb-30">
                                <div class="product-img-action-wrap">
                                    <div class="product-img product-img-zoom">
                                        <a href="{{ url('/' . $p->slug) }}">
                                            @if($p->image)
                                                @foreach($p->image as $k => $image)
                                                    @if($k == 0)
                                                    <img class="default-img" src="{{ isset($image['small']) && $image['small'] ? $image['small'] : '' }}" alt="{{ $p->title }}">
                                                    @endif
                                                @endforeach
                                            @else
                                            <img class="default-img" src="{{ url('/frontend/assets/imgs/shop/product-2-1.jpg') }}" alt="{{ $p->title }}">
                                            @endif
                                            @if($p->offer)
                                            <div class="offer-icon">
                                                <img src="{{ url('/frontend/assets/imgs/offer2.png') }}" alt="Offer">
                                            </div>
                                            @endif
                                        </a>
                                    </div>
                                </div>
                                @if($p->colors && $p->colors->count() > 1)
                                <div class="product-card-colors" aria-label="Available colours">
                                    @foreach($p->colors as $color)
                                    <span class="product-card-color" title="{{ $color->title }}" aria-label="{{ $color->title }}" style="{{ count(explode(',', $color->color_code)) > 1 ? 'background:linear-gradient(' . $color->color_code . ')' : 'background-color:' . $color->color_code }}"></span>
                                    @endforeach
                                </div>
                                @endif
                                <div class="product-content-wrap">
                                    <h2><a href="{{ url('/' . $p->slug) }}">{{ $p->title }}</a></h2>
                                    @if($p->sku_number)
                                    <div><span>SKU: {{ $p->sku_number }}</span></div>
                                    @endif
                                    <div class="product-price">
                                        <span>{{ _currency($p->price) }}</span>
                                        @if($p->max_price)
                                        <span class="old-price">{{ _currency($p->max_price) }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif
                @include('frontend.school.schoolSection')
            </div>
			@include('frontend.school.sidebar')        
        </div>
    </div>
</section>
@endsection
@push('scripts')
<script>var schoolPageId = '{{ $schoolId }}';</script>
<script>var brandSlug = "{{isset($brand) && $brand ? $brand->slug : ''}}";</script>
<script>var brandPage = "{{ isset($brandPage) && $brandPage ? 'true' : 'false'}}";</script>
@endpush