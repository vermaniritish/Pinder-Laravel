<?php use App\Models\Admin\HomePage; ?>
<?php if($products && $products->count() > 0 ): ?>
<div class="row mt-60">
    <div class="col-12">
        <h3 class="section-title style-1 mb-30">{{ $title }}</h3>
    </div>
    <div class="col-12 related-products-wrap">
        <div class="slider-arrow related-products-arrows" id="related-products-carousel-arrows"></div>
        <div class="related-products related-products-carousel" id="related-products-carousel">
            @foreach($products as $p)
            <div class="related-product-slide">
                <div class="product-cart-wrap small">
                    <div class="product-img-action-wrap">
                        <div class="product-img product-img-zoom">
                            <a href="{{ url('/' . $p->slug) }}" tabindex="0">
                                @if($p->image)
                                <?php 
                                foreach($p->image as $k => $image): if($k > 0) continue;?>
                                <img class="default-img" src="{{ isset($image['small']) && $image['small'] ? $image['small'] : '' }}" alt="product-img">
                                <?php endforeach; ?>
                                @else
                                <img class="default-img" src="{{ url('/frontend/assets/imgs/shop/product-2-1.jpg') }}" alt="">
                                @endif
                                @if($p->offer)
                                <div class="offer-icon">
                                    <img src="{{url('/frontend/assets/imgs/offer2.png')}}" alt="Offer">
                                </div>
                                @endif
                            </a>
                        </div>
                    </div>
                    @if($p->colors && $p->colors->count() > 1)
                    <div class="product-card-colors" aria-label="Available colours">
                        @foreach($p->colors as $color)
                        <span class="product-card-color" title="{{ $color->title }}" data-color="{{ $color->title }}" aria-label="{{ $color->title }}" style="{{ count(explode(',', $color->color_code)) > 1 ? 'background:linear-gradient(' . $color->color_code . ')' : 'background-color:' . $color->color_code }}"></span>
                        @endforeach
                    </div>
                    @endif
                    <div class="product-content-wrap">
                        <h2><a href="{{ url('/'.$p->slug) }}">{{ $p->title }}</a></h2>
                        @if($p->sku_number)
                        <div><span>SKU: {{$p->sku_number}}</span></div>
                        @endif
                        <div class="product-price">
                            <span>{{_currency($p->price)}}</span>
                            @if($p->max_price)
                            <span class="old-price">{{_currency($p->max_price)}}</span>
                            @endif
                            <!-- ex. VAT -->
                        </div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>
@push('afterscripts')
<style>
    .related-products-wrap { position: relative; }
    .related-products-carousel .related-product-slide { padding: 0 8px; }
    .related-products-carousel .product-cart-wrap { margin-bottom: 0; }
    .related-products-carousel .product-content-wrap { padding: 10px 6px 12px; }
    .related-products-carousel .product-content-wrap h2 { font-size: 14px; line-height: 1.35; margin-bottom: 4px; }
    .related-products-carousel .product-content-wrap span { font-size: 12px; }
    .related-products-carousel .product-price span { font-size: 15px; }
    .related-products-carousel .product-card-colors { margin-top: 6px; }
    .related-products-arrows .slider-btn { width: 36px; height: 36px; line-height: 36px; }
    .related-products-arrows .slider-btn.slider-prev { left: -6px; }
    .related-products-arrows .slider-btn.slider-next { right: -6px; }
</style>
<script>
    // Runs after the product page's Vue app has mounted (afterscripts stack),
    // so Vue does not re-render the carousel markup after Slick builds it.
    $(function () {
        var $carousel = $('#related-products-carousel');
        if (!$carousel.length || $carousel.hasClass('slick-initialized')) return;
        $carousel.slick({
            dots: false,
            arrows: true,
            infinite: $carousel.children().length > 5,
            autoplay: true,
            autoplaySpeed: 3000,
            speed: 600,
            slidesToShow: 5,
            slidesToScroll: 1,
            responsive: [
                { breakpoint: 1200, settings: { slidesToShow: 4 } },
                { breakpoint: 992,  settings: { slidesToShow: 3 } },
                { breakpoint: 768,  settings: { slidesToShow: 2 } }
            ],
            prevArrow: '<span class="slider-btn slider-prev"><i class="fi-rs-angle-left"></i></span>',
            nextArrow: '<span class="slider-btn slider-next"><i class="fi-rs-angle-right"></i></span>',
            appendArrows: '#related-products-carousel-arrows'
        });
    });
</script>
@endpush
<?php endif; ?>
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