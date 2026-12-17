<template v-for="(product, index) in listing" v-if="listing && listing.length > 0">
    <div class="col-12 mb-20" v-if="isStaffUniform(product) && (index === 0 || !isStaffUniform(listing[index - 1]))">
        <h3 class="text-brand mb-20">Staff Uniforms</h3>
    </div>
    <div class="col-lg-3 col-md-3 col-6 col-sm-6">
        <div class="product-cart-wrap mb-30">
            <div class="product-img-action-wrap">
                <div class="product-img product-img-zoom">
                    <a :href="'/'+product.slug">
                        <img v-for="(image, k) in product.image" v-if="k < 1" class="default-img" :src="image && image.small ? image.small : (site_url + '/frontend/assets/imgs/shop/product-3-1.jpg')" alt="product-img">
                        <img v-for="(image, k) in product.image" v-if="k == 1" class="hover-img" :src="image && image.small ? image.small : (site_url + '/frontend/assets/imgs/shop/product-3-1.jpg')" alt="product-img">
                        <div class="offer-icon" v-if="product.offer">
                            <img src="{{url('/frontend/assets/imgs/offer2.png')}}" alt="Offer">
                        </div>
                        <div class="offer-icon" v-if="product.offer_id">
                            <img src="{{url('/frontend/assets/imgs/offer2.png')}}" alt="Offer">
                        </div>
                    </a>
                </div>

                <div class="product-badges product-badges-position product-badges-mrg" v-if="(product.sale_price*1) > 0">
                    <span class="best">Sale</span>
                </div>
            </div>
            <div class="product-card-colors" v-if="product.colors && product.colors.length > 1" aria-label="Available colours" style="display:block">
                <span v-for="color in product.colors" :key="color.id" class="product-card-color" :title="color.title" :data-color="color.title" :aria-label="color.title" tabindex="0" :style="color.color_code && color.color_code.split(',').length > 1 ? `background:linear-gradient(${color.color_code})` : `background-color:${color.color_code}`"></span>
            </div>
            <div class="product-content-wrap">
                <div class="product-category">
                    <a :href="'/'+product.slug">@{{product.category}} @{{product.gender ? `, `+product.gender : ''}}</a>
                </div>
                <h2><a :href="'/'+product.slug">@{{product.title}}</a></h2>
                <div><span>SKU: @{{product.sku_number}}</span></div>
                <div class="product-price">
                    <span>@{{currency(product.price)}}</span>
                    <span v-if="product.max_price" class="old-price">@{{currency(product.max_price)}}</span>
                </div>
            </div>
        </div>
    </div>
</template>
<div class="col-12 mb-30" v-if="empty"><div>No records are available. Please adjust your filters criteria!</div></div>