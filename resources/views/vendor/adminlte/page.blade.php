@extends('adminlte::master')

@inject('layoutHelper', 'JeroenNoten\LaravelAdminLte\Helpers\LayoutHelper')

@section('adminlte_css')
    @stack('css')
    @yield('css')
@stop

@section('classes_body', $layoutHelper->makeBodyClasses())

@section('body_data', $layoutHelper->makeBodyData())

@section('body')
    <div class="wrapper">

        {{-- Top Navbar --}}
        @if ($layoutHelper->isLayoutTopnavEnabled())
            @include('adminlte::partials.navbar.navbar-layout-topnav')
        @else
            @include('adminlte::partials.navbar.navbar')
        @endif

        {{-- Left Main Sidebar --}}
        @if (!$layoutHelper->isLayoutTopnavEnabled())
            @include('adminlte::partials.sidebar.left-sidebar')
        @endif

        {{-- Content Wrapper --}}
        @empty($iFrameEnabled)
            @include('adminlte::partials.cwrapper.cwrapper-default')
        @else
            @include('adminlte::partials.cwrapper.cwrapper-iframe')
        @endempty

        {{-- Footer (always include) --}}
        @include('adminlte::partials.footer.footer')

        {{-- Right Control Sidebar --}}
        @if ($layoutHelper->isRightSidebarEnabled())
            @include('adminlte::partials.sidebar.right-sidebar')
        @endif

    </div>
@stop

@section('adminlte_js')
    @stack('js')
    @yield('js')
    <script>
        (function() {
            var hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
            var bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

            function tick(el) {
                var now = new Date(new Date().toLocaleString('en-US', {
                    timeZone: 'Asia/Jakarta'
                }));
                el.textContent = hari[now.getDay()] + ', ' + now.getDate() + ' ' + bulan[now.getMonth()] + ' ' + now
                    .getFullYear() +
                    '  ·  ' + String(now.getHours()).padStart(2, '0') + ':' + String(now.getMinutes()).padStart(2,
                    '0') + ':' + String(now.getSeconds()).padStart(2, '0') + ' WIB';
            }

            function initClock() {
                var navRight = document.querySelector('.main-header .navbar-nav.ml-auto');
                if (!navRight) return;
                var li = document.createElement('li');
                li.className = 'nav-item d-flex align-items-center px-3';
                var span = document.createElement('span');
                span.style.cssText = 'font-size:0.88rem;font-weight:500;white-space:nowrap;';
                li.appendChild(span);
                navRight.insertBefore(li, navRight.firstChild);
                tick(span);
                setInterval(function() {
                    tick(span);
                }, 1000);
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initClock);
            } else {
                initClock();
            }
        })();
    </script>
    @auth
        <script>
            (function() {
                var inactivityLimit = 10 * 60 * 1000;
                var logoutTimer;
                var loggedOut = false;

                function logoutForInactivity() {
                    if (loggedOut) return;
                    loggedOut = true;

                    // Gunakan fetch agar redirect tetap dilakukan walaupun sesi
                    // sudah kadaluarsa dan endpoint logout mengembalikan 419.
                    var loginUrl = @json(route('login'));
                    var redirectToLogin = function() {
                        window.location.replace(loginUrl);
                    };
                    var redirectFallback = setTimeout(redirectToLogin, 2000);
                    fetch(@json(route('logout')), {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'X-CSRF-TOKEN': @json(csrf_token()),
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                    }).finally(function() {
                        clearTimeout(redirectFallback);
                        redirectToLogin();
                    });
                }

                // Jika sesi berakhir saat pengguna sedang melakukan request,
                // langsung arahkan ke halaman login tanpa menunggu timer.
                if (window.jQuery) {
                    $(document).ajaxError(function(event, xhr) {
                        if ([401, 419].indexOf(xhr.status) !== -1 && !loggedOut) {
                            loggedOut = true;
                            window.location.replace(@json(route('login')));
                        }
                    });
                }

                function resetInactivityTimer() {
                    if (loggedOut) return;
                    clearTimeout(logoutTimer);
                    logoutTimer = setTimeout(logoutForInactivity, inactivityLimit);
                }

                ['click', 'keydown', 'scroll', 'touchstart', 'mousemove'].forEach(function(eventName) {
                    document.addEventListener(eventName, resetInactivityTimer, { passive: true });
                });
                resetInactivityTimer();
            })();
        </script>
    @endauth
@stop
