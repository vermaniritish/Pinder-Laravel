<?php use App\Models\Admin\HomePage; ?>
@extends('layouts.frontendlayout')
@push('meta')
<title>Pinders Schoolwear | Official School Uniforms Online</title>
<meta name="description" content="Shop official school uniforms online at Pinders Schoolwear. Trusted by hundreds of schools across Sheffield, Rotherham and Chesterfield. Find your school and order today.">
<meta property="og:title" content="Pinders Schoolwear | Official School Uniforms Online">
<meta property="og:type" content="website">
<meta property="og:url" content="https://www.pindersschoolwear.com/">
<style>
    #homepage-popup .homepage-popup-layout {
        display: flex;
        align-items: center;
        gap: 1.5rem;
    }

    #homepage-popup .homepage-popup-layout > div {
        flex: 1 1 0;
        min-width: 0;
    }

    #homepage-popup .homepage-popup-image img {
        display: block;
        width: 100%;
        height: auto;
    }

    #homepage-popup .homepage-popup-copy {
        overflow-wrap: anywhere;
    }

    @media (max-width: 575.98px) {
        #homepage-popup .homepage-popup-layout {
            flex-direction: column;
            align-items: stretch;
        }

        #homepage-popup .homepage-popup-layout > div {
            flex: 1 1 auto;
            width: 100%;
        }
    }
	
	
	/* make the slider exactly as tall as its image (removes the empty space under it) */
  .home-slider{padding-bottom:0 !important}
  .pfs-wrap .single-hero-slider > .container{padding:0 !important;max-width:none !important}
  .pfs-wrap .slider-1-height-3{height:auto !important}
  .pfs-wrap .slider-img{position:static !important}
  .pfs-wrap .slider-img img{width:100%;display:block}

  /* the box: its middle sits on the bottom edge of the slider */
  .pfs-wrap{margin-bottom:40px}          /* ← space under the box: lower = less white space */
  .pfs-box{position:absolute;z-index:5;top:92%;left:50%;transform:translate(-50%,-50%);
    width:78%;max-width:620px;box-sizing:border-box;background:#122246;text-align:center;
    padding:26px 40px 30px;box-shadow:0 10px 30px rgba(18,34,70,.25)}
  .pfs-box__title{margin:0 0 16px;color:#fff;font-family:Spartan,Lato,sans-serif;font-weight:500;
    font-size:26px;line-height:1.2;letter-spacing:3px;text-transform:uppercase}
  .pfs-box__bar{display:flex;align-items:center;justify-content:space-between;height:48px;
    padding:0 18px;background:#fff;text-decoration:none;font-family:Lato,sans-serif;
    font-size:16px;color:#8a8f99;transition:box-shadow .2s}
  .pfs-box__bar i{color:#122246;font-size:17px}
  .pfs-box__bar:hover,.pfs-box__bar:focus{color:#8a8f99;box-shadow:0 0 0 3px #c8a24a}

  /* tablets & phones: box sits just under the slider */
  @media (max-width:991px){
    .pfs-wrap{margin-bottom:0}
    .pfs-box{position:relative;top:auto;left:auto;transform:none;margin:-25px auto 25px;width:92%}
  }
  @media (max-width:575px){
    .pfs-box{padding:20px 16px 22px}
    .pfs-box__title{font-size:19px;letter-spacing:2px;margin-bottom:12px}
    .pfs-box__bar{height:44px;font-size:15px}
  }
  
  /* ===== Category cards with photos ===== */
.cat-cards .row{row-gap:20px}

.cat-cards .banner-features{
  padding:0 !important;
  height:100%;
  background:#fff;
  border:1.5px solid #b7c7ec;
  border-radius:14px;
  overflow:hidden;
  box-shadow:0 6px 18px rgba(18,34,70,.08);
  transition:transform .25s, box-shadow .25s;
}
.cat-cards .banner-features:hover{
  transform:translateY(-5px);
  box-shadow:0 14px 28px rgba(18,34,70,.16);
}
.cat-cards .banner-features a{display:block;text-decoration:none}

/* photo fills the top of the card */
.cat-cards .banner-features img{
  display:block;
  width:100%;
  height:auto;
  aspect-ratio:7/8;
  object-fit:cover;
  margin:0 !important;
  border-radius:0;
}

/* light-blue label underneath */
.cat-cards .banner-features h4{
  display:flex !important;
  align-items:center;
  justify-content:center;
  width:auto !important;
  min-height:46px;
  margin:8px !important;
  padding:8px 6px !important;
  background:#d3defa !important;
  border-radius:10px !important;
  color:#122246 !important;
  font-family:Spartan, Lato, sans-serif;
  font-weight:700;
  font-size:15px !important;
  line-height:1.2;
  text-align:center;
}
@media (max-width:1199px){
  .cat-cards .banner-features h4{font-size:14px !important}
}
</style>
@endpush
@section('content')

<section class="home-slider position-relative pt-25 pb-20">
    <div class="container">
        <div class="row">
            <div class="col-lg-9">
				<div class="position-relative pfs-wrap">
					<div class="hero-slider-1 style-3 dot-style-1 dot-style-1-position-1">
						@foreach($sliders as $s)
						<div class="single-hero-slider single-animation-wrap">
							<div class="container">
								<div class="slider-1-height-3 slider-animated-1">
									<div class="hero-slider-content-2">
										@if($s->label)
										<h4 class="animated">{{$s->label}}</h4>
										@endif
										@if($s->heading)
										<h2 class="animated fw-900"><?php echo nl2br($s->heading) ?></h2>
										@endif
										@if($s->sub_heading)
										<h1 class="animated fw-900 text-brand">{{$s->sub_heading}}</h1>
										@endif
										@if($s->small_text)
										<p class="animated">{{$s->small_text}}</p>
										@endif
										@if($s->button_status)
										<a class="animated btn btn-brush btn-brush-3" href="{{ $s->button_url }}">{{ $s->button_title }}</a>
										@endif
									</div>
									<div class="slider-img">
										@if($s->image)
										<a href="{{ $s->button_url }}"><img src="{{ url($s->image) }}" alt=""></a>
										@endif
									</div>
								</div>
							</div>
						</div>
						@endforeach
					</div>
					<div class="slider-arrow hero-slider-1-arrow style-3"></div>

					{{-- Find Your School box --}}
					<div class="pfs-box">
						<h2 class="pfs-box__title">Find Your School</h2>
						<div>
							<input type="text" class="form-control" placeholder="Search..." id="school-search" />
						</div>
					</div>
				</div>
			</div>
            <div class="col-lg-3 d-md-none d-lg-block">
                @if($rightTopSlide)
                <div class="banner-img banner-1 wow fadeIn  animated home-3 w-100">
                    <a href="{{ $rightTopSlide->button_url }}"><img class="border-radius-10 w-100" src="{{ url($rightTopSlide->image) }}" alt=""></a>
                    <div class="banner-text">
                        <span>{{$rightTopSlide->label}}</span>
                        <h4><?php echo nl2br($rightTopSlide->heading) ?></h4>
                        <a href="{{ $rightTopSlide->button_url }}">{{ $rightTopSlide->button_title }} <i class="fi-rs-arrow-right"></i></a>
                    </div>
                </div>
                @endif
                @if($rightBottomSlide)
                <div class="banner-img banner-2 wow fadeIn  animated mb-0 w-100">
                    <a href="{{ $rightBottomSlide->button_url }}"><img class="border-radius-10 w-100" src="{{ url($rightBottomSlide->image) }}" alt=""></a>
                    <div class="banner-text">
                        <span>{{$rightBottomSlide->label}}</span>
                        <h4><?php echo nl2br($rightBottomSlide->heading) ?></h4>
                        <a href="{{ $rightBottomSlide->button_url }}">{{ $rightBottomSlide->button_title }} <i class="fi-rs-arrow-right"></i></a>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
</section>
        <section class="featured section-padding">
            <div class="container cat-cards">
                <div class="row">
                    @for($k = 1; $k <= 6; $k++)
                     <div class="col-lg-2 col-md-4 mb-md-3 mb-lg-0">
                        <div class="banner-features wow fadeIn animated hover-up animated">
                            <a href="{{ HomePage::get('grid_link_'.$k) }}">
                                <img src="{{ url(HomePage::get('grid_image_'.$k)) }}" alt="">
                                <h4 class="bg-2">{{HomePage::get('grid_title_'.$k)}}</h4>
                            </a>
                        </div>
                    </div>
                    @endfor
                </div>
            </div>
        </section>
        @if($featuredProducts->count() > 0 || $trendingProducts->count() > 0 || $newProducts->count() > 0)
        <section class="product-tabs section-padding wow fadeIn animated">
            <div class="container">
                <div class="tab-header">
                    <ul class="nav nav-tabs" id="myTab" role="tablist">
                        @if($featuredProducts->count() > 0)
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="nav-tab-one" data-bs-toggle="tab" data-bs-target="#tab-one" type="button" role="tab" aria-controls="tab-one" aria-selected="true">Offers</button>
                        </li>
                        @endif
                        @if($trendingProducts->count() > 0)
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="nav-tab-two" data-bs-toggle="tab" data-bs-target="#tab-two" type="button" role="tab" aria-controls="tab-two" aria-selected="false">Leavers 27</button>
                        </li>
                        @endif
                        @if($newProducts->count() > 0)
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="nav-tab-three" data-bs-toggle="tab" data-bs-target="#tab-three" type="button" role="tab" aria-controls="tab-three" aria-selected="false">New added</button>
                        </li>
                        @endif
                    </ul>
                    <!-- <a href="category-products.php" class="view-more d-none d-md-flex">View More<i class="fi-rs-angle-double-small-right"></i></a> -->
                </div>
                <!--End nav-tabs-->
                <div class="tab-content wow fadeIn animated" id="myTabContent">
                    @if($featuredProducts)
                    <div class="tab-pane fade show active" id="tab-one" role="tabpanel" aria-labelledby="tab-one">
                        <div class="row product-grid-4">
                            @foreach($featuredProducts as $product)
                            @include('frontend.home.product', ['product' => $product])
                            @endforeach
                        </div>
                        <!--End product-grid-4-->
                    </div>
                    @endif
                    @if($trendingProducts)
                    <!--En tab one (Featured)-->
                    <div class="tab-pane fade" id="tab-two" role="tabpanel" aria-labelledby="tab-two">
                        <div class="row product-grid-4">
                            @foreach($trendingProducts as $product)
                            @include('frontend.home.product', ['product' => $product])
                            @endforeach
                        </div>
                        <!--End product-grid-4-->
                    </div>
                    @endif
                    @if($newProducts)
                    <div class="tab-pane fade" id="tab-three" role="tabpanel" aria-labelledby="tab-three">
                        <div class="row product-grid-4">
                            @foreach($newProducts as $product)
                            @include('frontend.home.product', ['product' => $product])
                            @endforeach
                        </div>
                        <!--End product-grid-4-->
                    </div>
                    @endif
                </div>
                <!--End tab-content-->
            </div>
        </section>
        @endif
        <section class="banner-2 section-padding pb-0">
            <div class="container">
                <div class="banner-img banner-big wow fadeIn animated f-none">
                    <?php $image = HomePage::get('banner_1_image'); ?>
                    <img src="{{ url($image ? $image : '/frontend/assets/imgs/banner/banner-4.png')}}" alt="">
                    <div class="banner-text d-md-block d-none">
                        <h4 class="mb-15 mt-40 text-brand">{{ HomePage::get('banner_1_label') }}</h4>
                        <h1 class="fw-600 mb-20"><?php echo nl2br(HomePage::get('banner_1_heading')) ?></h1>
                        @if(HomePage::get('banner_1_button_status'))
                        <a href="{{HomePage::get('banner_1_button_url')}}" class="btn">{{HomePage::get('banner_1_button_title')}} <i class="fi-rs-arrow-right"></i></a>
                        @endif
                    </div>
                </div>
            </div>
        </section>
        @if($categories)
        <section class="popular-categories section-padding mt-15">
            <div class="container wow fadeIn animated">
                <h3 class="section-title mb-20"><span>Popular</span> Categories</h3>
                <div class="carausel-6-columns-cover position-relative">
                    <div class="slider-arrow slider-arrow-2 carausel-6-columns-arrow" id="carausel-6-columns-arrows"></div>
                    <div class="carausel-6-columns" id="carausel-6-columns">
                        @foreach($categories as $c)
                        <div class="card-1">
                            <figure class=" img-hover-scale overflow-hidden">
                                <a href="{{$c->slug ? '/'.$c->slug : ''}}"><img src="{{ $c->image ? url($c->image) : '/frontend/assets/imgs/shop/product-3-2.jpg'}}" alt=""></a>
                            </figure>
                            <h5><a href="{{$c->slug ? '/'.$c->slug : ''}}">{{$c->title}}</a></h5>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>
        @endif
        <section class="banners mb-20">
            <div class="container">
                <div class="row">
                    <?php $pros = ['left', 'mid', 'right'] ?>
                    @foreach($pros as $k => $v)
                    <div class="col-lg-4 col-md-6">
                        <div class="banner-img wow fadeIn animated">
                            <img src="{{url(HomePage::get($v.'_grid_image'))}}" alt="">
                            <div class="banner-text">
                                <span>{{HomePage::get($v.'_grid_label')}}</span>
                                <h4><?php echo nl2br(HomePage::get($v.'_grid_heading')) ?></h4>
                                @if(HomePage::get($v.'_grid_button_status'))
                                <a href="{{HomePage::get($v.'_grid_button_url')}}">{{HomePage::get($v.'_grid_button_title')}} <i class="fi-rs-arrow-right"></i></a>
                                @endif
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </section>
        <section class="deals section-padding">
            <div class="container">
                <div class="row">
                    @if(HomePage::get('deal_day_enable'))
                    <div class="col-lg-6 deal-co">
                        <?php $image = HomePage::get('deal_day_image') ?>
                        <div class="deal wow fadeIn animated mb-md-4 mb-sm-4 mb-lg-0" style="background-image: url({{ url($image ? $image : '/frontend/assets/imgs/banner/menu-banner-7.jpg')}});">
                            <div class="deal-top">
                                <h2 class="text-brand">{{HomePage::get('deal_day_label')}}</h2>
                                <h5><?php echo nl2br(HomePage::get('deal_day_heading')) ?></h5>
                            </div>
                            <div class="deal-content">
                                <h6 class="product-title"><a href="javascript:;"><?php echo nl2br(HomePage::get('deal_day_subheading')) ?></a></h6>
                                
                                @if(HomePage::get('deal_day_price_enable'))
                                <div class="product-price"><span class="new-price">£{{HomePage::get('deal_day_sale_price')}}</span><span class="old-price">£{{HomePage::get('deal_day_actual_price')}}</span></div>
                                @endif
                            </div>
                            <div class="deal-bottom">
                                @if(HomePage::get('deal_day_offer_days_enable'))
                                <p>Hurry Up! Offer End In:</p>
                                <div class="deals-countdown" data-countdown="{{ date('Y/m/d H:i:s', strtotime(HomePage::get('deal_day_offer_days'))) }}"></div>
                                @endif
                                @if(HomePage::get('deal_day_button_status'))
                                <a href="{{HomePage::get('deal_day_button_url')}}" class="btn hover-up">{{HomePage::get('deal_day_button_title')}} <i class="fi-rs-arrow-right"></i></a>
                                @endif
                            </div>
                        </div>
                    </div>
                    @endif
                    @if(HomePage::get('deal_day_2_enable'))
                    <div class="col-lg-6 deal-co">
                        <?php $image = HomePage::get('deal_day_2_image') ?>
                        <div class="deal wow fadeIn animated mb-md-4 mb-sm-4 mb-lg-0" style="background-image: url({{ url($image ? $image : '/frontend/assets/imgs/banner/menu-banner-7.jpg')}});">
                            <div class="deal-top">
                                <h2 class="text-brand">{{HomePage::get('deal_day_2_label')}}</h2>
                                <h5><?php echo nl2br(HomePage::get('deal_day_2_heading')) ?></h5>
                            </div>
                            <div class="deal-content">
                                <h6 class="product-title"><a href="javascript:;"><?php echo nl2br(HomePage::get('deal_day_2_subheading')) ?></a></h6>
                                @if(HomePage::get('deal_day_2_price_enable'))
                                <div class="product-price"><span class="new-price">£{{HomePage::get('deal_day_2_sale_price')}}</span><span class="old-price">£{{HomePage::get('deal_day_2_actual_price')}}</span></div>
                                @endif
                            </div>
                            <div class="deal-bottom">
                                @if(HomePage::get('deal_day_2_offer_days_enable'))
                                <p>Hurry Up! Offer End In:</p>
                                <div class="deals-countdown" data-countdown="{{ date('Y/m/d H:i:s', strtotime(HomePage::get('deal_day_2_offer_days'))) }}"></div>
                                @endif
                                @if(HomePage::get('deal_day_2_button_status'))
                                <a href="{{HomePage::get('deal_day_2_button_url')}}" class="btn hover-up">{{HomePage::get('deal_day_2_button_title')}} <i class="fi-rs-arrow-right"></i></a>
                                @endif
                            </div>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </section>
        <?php 
        $brands = HomePage::get('featured_brands');
        $brands = $brands ? json_decode($brands) : [];
        
        $brandLinks = HomePage::get('brand_links');
        $brandLinks = $brandLinks ? json_decode($brandLinks) : [];
        ?>
        @if($brands)
        <section class="section-padding">
            <div class="container pb-20">
                <h3 class="section-title mb-20 wow fadeIn animated"><span>Featured</span> Brands</h3>
                <div class="carausel-6-columns-cover position-relative wow fadeIn animated">
                    <div class="slider-arrow slider-arrow-2 carausel-6-columns-arrow" id="carausel-6-columns-3-arrows"></div>
                    <div class="carausel-6-columns text-center" id="carausel-6-columns-3">
                        @foreach($brands as $k => $b)
                        <div class="brand-logo">
                            @if(isset($brandLinks[$k]) && $brandLinks[$k])
                            <a href="{{ $brandLinks[$k] }}">
                                <img class="img-grey-hover" src="{{ url($b) }}" alt="">
                            </a>
                            @else
                            <img class="img-grey-hover" src="{{ url($b) }}" alt="">
                            @endif
                            
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>
        @endif
        @if(HomePage::get('homepage_popup_enabled'))
        <div class="modal fade" id="homepage-popup" tabindex="-1" aria-label="Homepage promotion" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content">
                    <div class="modal-header border-0 pb-0">
                        @if(HomePage::get('homepage_popup_title'))
                        <h5 class="modal-title">{{ HomePage::get('homepage_popup_title') }}</h5>
                        @endif
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body pt-3">
                        <div class="homepage-popup-layout" style="display:block">
                            @if(HomePage::get('homepage_popup_image'))
                            <div class="homepage-popup-image">
                                <img class="img-fluid w-100" src="{{ url(HomePage::get('homepage_popup_image')) }}" alt="{{ HomePage::get('homepage_popup_title') ?: 'Homepage promotion' }}">
                            </div>
                            @endif
                            @if(HomePage::get('homepage_popup_content'))
                            <div class="homepage-popup-copy">
                                {!! HomePage::get('homepage_popup_content') !!}
                            </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @push('afterscripts')
        <script>
            window.setTimeout(function () {
                var popup = document.getElementById('homepage-popup');
                if (popup) {
                    new bootstrap.Modal(popup).show();
                }
            }, 1000);
        </script>
        @endpush
        @endif
@endsection
