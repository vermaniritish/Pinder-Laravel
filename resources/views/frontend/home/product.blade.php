<div class="col-lg-3 col-md-4 col-6 col-sm-6">
    <div class="product-cart-wrap mb-30">
        <div class="product-img-action-wrap">
            <div class="product-img product-img-zoom">
                <a href="{{ url('/'.$product->slug) }}">
                    @if($product->image)
                        @foreach($product->image as $k => $image)
                            @if($k < 1)
                            <img class="default-img" src="{{ $image && $image['small'] ? url($image['small']) : url('/frontend/assets/imgs/shop/product-3-1.jpg') }}" alt="product-img">
                            @endif
                        @endforeach
                        @foreach($product->image as $k => $image)
                            @if($k == 1)
                            <img class="hover-img" src="{{ $image && $image['small'] ? url($image['small']) : url('/frontend/assets/imgs/shop/product-3-1.jpg') }}" alt="product-img">
                            @endif
                        @endforeach
                    
                    @else
                        <img class="default-img" src="{{ url('/frontend/assets/imgs/shop/product-3-1.jpg') }}" alt="product-img">
                    @endif
                    @if($product->offer)
                    <div class="offer-icon">
                        <img src="{{url('/frontend/assets/imgs/offer2.png')}}" alt="Offer">
                    </div>
                    @endif
                </a>
            </div>
            @if($product['sale_price'] && $product['sale_price'] > 0)
            <div class="product-badges product-badges-position product-badges-mrg">
                <span class="best">Sale</span>
            </div>
            @endif
        </div>
        @if($product->colors && $product->colors->count() > 1)
        <div class="product-card-colors" aria-label="Available colours">
            @foreach($product->colors as $color)
            <span class="product-card-color" title="{{ $color->title }}" data-color="{{ $color->title }}" aria-label="{{ $color->title }}" style="{{ count(explode(',', $color->color_code)) > 1 ? 'background:linear-gradient(' . $color->color_code . ')' : 'background-color:' . $color->color_code }}"></span>
            @endforeach
        </div>
        @endif
        <div class="product-content-wrap">
            <div class="product-category">
                @if(isset($product['school']) && $product['school'])
                <a  style="font-size: 14px !important;color: #0056b3;font-weight: bold;" href="{{ url('/'.$product->slug) }}">{{$product['school']}}</a>
                @else
                <a href="{{ url('/'.$product->slug) }}">{{$product['category']}} {{$product['gender'] ? ', '.$product['gender'] : ''}}</a>
                @endif
            </div>
            <h2><a href="{{ url('/'.$product->slug) }}">{{$product['title']}}</a></h2>
            <div><span>SKU: {{$product['sku_number']}}</span></div>
            <div class="product-price">
                <span>{{_currency($product['price'])}}</span>
                @if($product['max_price'])
                <span class="old-price">{{_currency($product['max_price'])}}</span>
                @endif
                <!-- ex. VAT -->
            </div>
        </div>
    </div>
</div>