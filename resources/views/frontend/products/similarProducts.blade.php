<?php use App\Models\Admin\HomePage; ?>
@include('frontend.products.productCarousel', ['products' => $products, 'title' => $title, 'carouselId' => 'related-products-carousel'])
@if(isset($otherProducts))
@include('frontend.products.productCarousel', ['products' => $otherProducts, 'title' => 'Other Products', 'carouselId' => 'other-products-carousel'])
@endif
<div class="banner-img banner-big wow fadeIn f-none animated mt-50">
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