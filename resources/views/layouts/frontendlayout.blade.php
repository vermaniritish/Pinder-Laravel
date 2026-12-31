<?php
use App\Models\Admin\Settings;
$favicon = Settings::get('favicon');
$logo = Settings::get('logo');
$companyName = Settings::get('company_name');
$googleKey = Settings::get('google_api_key');
$gstTax = Settings::get('gst');
$version = '3.41';
?>
<!DOCTYPE html>
<html class="no-js" lang="en">
<head>
    <meta charset="utf-8">
    @stack('meta')
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Favicon -->
    <link rel="icon" href="{{ url($favicon ?: 'frontend/assets/imgs/theme/favicon.ico') }}">
    <!-- Template CSS -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins&amp;family=Montserrat&amp;family=Playfair+Display&amp;family=Roboto&amp;family=Lobster&amp;family=Pacifico&amp;family=Oswald&amp;family=Raleway&amp;display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.9.0/css/all.min.css" integrity="sha512-q3eWabyZPc1XTCmF+8/LuE1ozpg5xxn7iO89yfSOd5/oKvyqLngoNGsx8jq92Y8eXJ/IRxQbEC+FGSYxtk2oiw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="{{ url('frontend/assets/css/main.css?v=' . $version) }}">
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">
    <link rel="stylesheet" href="{{ url('frontend/assets/css/chatbot.css?v=' . $version) }}">
    
    <script src="https://www.paypal.com/sdk/js?client-id=AcHH3SOCSzLpPXioPVl5m15be29_PrHru6j0v6aVpcQdx9padzQ3EXfXVPkBStFVx-7FZZ4ZJzDNKxKh&currency=GBP"></script>
	<style>
	.main-menu.main-menu-padding-1 > nav > ul > li {
  padding: 0 12px !important;
}
</style>
</head>

<body>
    <!-- Quick view -->
    
    @include('layouts.partials.preloader')
    @include('layouts.partials.header')
    <main class="main d-none">
        @yield('content')
    </main>
    @include('layouts.partials.footer')
    @include('layouts.partials.chatbot')
     <!-- Vendor JS-->

     <script>
        var site_url = "<?php echo url('/'); ?>";
        var admin_url = "<?php echo url('/admin/'); ?>";
        var current_url = "<?php echo url()->current(); ?>";
        var current_full_url = "<?php echo url()->full(); ?>";
        var previous_url = "<?php echo url()->previous(); ?>";
        var oneTimeLogoCost = "<?php echo Settings::get('one_time_setup_cost') ?>";
        var oneTimeLogoTxtCost = "<?php echo Settings::get('one_time_setup_cost_text') ?>";
        var freeLogoDiscount = <?php $d = Settings::get('free_logo_discount'); echo $d ? $d : 'null' ?>;
        var freeDelivery = <?php $d = Settings::get('free_delivery'); echo $d ? $d : json_encode(['min_cart_price' => 50]) ?>;
        var csrf_token = function() {
            return "<?php echo csrf_token(); ?>";
        }
        var sleep = function (ms) {
            return new Promise(resolve => setTimeout(resolve, ms));
        }
        var gstTax = function() {
            return "<?php echo $gstTax ?>";
        }
    </script>
    @stack('scripts')
    <script src="https://cdn.jsdelivr.net/npm/vue@2.7.16"></script>
    
    <script src="{{ url('frontend/assets/js/vendor/modernizr-3.6.0.min.js') }}"></script>
    <script src="{{ url('frontend/assets/js/vendor/jquery-3.6.0.min.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/jquery-validation@1.19.3/dist/jquery.validate.min.js"></script>
    <script src="<?php echo url('assets/js/jquery.form.min.js') ?>"></script>
    <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
    <script src="<?php echo url('assets/js/bootstrap-notify.js') ?>"></script>
    <script src="{{ url('frontend/assets/js/vendor/jquery-migrate-3.3.0.min.js') }}"></script>
    <script src="{{ url('frontend/assets/js/vendor/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ url('frontend/assets/js/plugins/slick.js') }}"></script>
    <script src="{{ url('frontend/assets/js/plugins/jquery.syotimer.min.js') }}"></script>
    <script src="{{ url('frontend/assets/js/plugins/wow.js') }}"></script>
    <script src="{{ url('frontend/assets/js/plugins/jquery-ui.js') }}"></script>
    <script src="{{ url('frontend/assets/js/plugins/perfect-scrollbar.js') }}"></script>
    <script src="{{ url('frontend/assets/js/plugins/magnific-popup.js') }}"></script>
    <script src="{{ url('frontend/assets/js/plugins/select2.min.js') }}"></script>
    <script src="{{ url('frontend/assets/js/plugins/waypoints.js') }}"></script>
    <script src="{{ url('frontend/assets/js/plugins/counterup.js') }}"></script>
    <script src="{{ url('frontend/assets/js/plugins/jquery.countdown.min.js') }}"></script>
    <script src="{{ url('frontend/assets/js/plugins/images-loaded.js') }}"></script>
    <script src="{{ url('frontend/assets/js/plugins/isotope.js') }}"></script>
    <script src="{{ url('frontend/assets/js/plugins/scrollup.js') }}"></script>
    <script src="{{ url('frontend/assets/js/plugins/jquery.vticker-min.js') }}"></script>
    <script src="{{ url('frontend/assets/js/plugins/jquery.theia.sticky.js') }}"></script>
    <script src="{{ url('frontend/assets/js/plugins/jquery.elevatezoom.js') }}"></script>
    <script src="{{ url('frontend/assets/js/main.js?v='.$version) }}"></script>
    <script src="{{ url('frontend/assets/js/shop.js?v='.$version) }}"></script>
    <script src="{{ url('frontend/assets/js/auth.js?v='.$version) }}"></script>
    <script src="{{ url('frontend/assets/js/product-listing.js?v='.$version) }}"></script>
    <script src="{{ url('frontend/assets/js/chatbot.js?v='.$version) }}"></script>
    @stack('afterscripts')
</body>

</html>