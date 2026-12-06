{{--
    Scripts every admin page needs. Plugins only one page uses are loaded by that page
    (daterangepicker: attendance settings; summernote: admission exam form).
--}}
<!-- Bootstrap 4 -->
<script src="{{asset('assets/plugins/bootstrap/js/bootstrap.bundle.min.js')}}"></script>
<!-- overlayScrollbars -->
<script src="{{asset('assets/plugins/overlayScrollbars/js/jquery.overlayScrollbars.min.js')}}"></script>
<!-- AdminLTE App -->
<script src="{{asset('assets/dist/js/adminlte.js')}}"></script>
@vite(['resources/js/app.js'])