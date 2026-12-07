{{-- Komponen bersama: navbar-pelapor. HTML dan CSS, tanpa React. --}}
<header class="reporter-navbar" data-layer="Header/Navbar Pelapor" data-layer-id="PEL-01-layer-1">
        @php
          $reporterName = auth()->user()->name;
          $reporterInitials = collect(preg_split('/\s+/', trim($reporterName)))
            ->filter()
            ->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');
        @endphp
        <a class="text-link logo" href="{{ route('dashboard.masyarakat') }}"><span class="logo-mark"><svg xmlns="http://www.w3.org/2000/svg" width="35" height="35" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-map-pin" aria-hidden="true">
              <path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"></path>
              <circle cx="12" cy="10" r="3"></circle></svg><svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-wrench" aria-hidden="true">
              <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.106-3.105c.32-.322.863-.22.983.218a6 6 0 0 1-8.259 7.057l-7.91 7.91a1 1 0 0 1-2.999-3l7.91-7.91a6 6 0 0 1 7.057-8.259c.438.12.54.662.219.984z"></path></svg></span><span>Fasilitas<span class="logo-qu">Qu</span><span class="logo-period">.</span></span></a>
        <nav id="reporter-navigation" aria-label="Navigasi Pelapor" data-layer="Navigasi" data-layer-id="PEL-01-layer-2">
          <a class="text-link {{ request()->routeIs('dashboard.masyarakat') ? 'is-active' : '' }}" href="{{ route('dashboard.masyarakat') }}">Beranda</a><a class="text-link {{ request()->routeIs('facilities.public.index', 'facilities.public.show') ? 'is-active' : '' }}" href="{{ route('facilities.public.index') }}">Fasilitas</a><a class="text-link {{ request()->routeIs('facilities.public.map') ? 'is-active' : '' }}" href="{{ route('facilities.public.map') }}">Peta</a><a class="text-link {{ request()->routeIs('reports.index', 'reports.show') ? 'is-active' : '' }}" href="{{ route('reports.index') }}">Laporan Saya</a>
        </nav>
        <div class="avatar-area">
          <button class="avatar-button" id="reporter-account-button" aria-expanded="false" aria-controls="reporter-account-menu" aria-label="Menu akun {{ $reporterName }}" type="button">
            <span class="avatar">{{ $reporterInitials }}</span>
            <span class="avatar-text"><strong>{{ $reporterName }}</strong><small>Pelapor</small></span>
            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"></path></svg>
          </button>
          <div class="avatar-dropdown" id="reporter-account-menu" hidden>
            <strong>{{ $reporterName }}</strong>
            <span class="muted">Akun pelapor</span>
            <form method="POST" action="{{ route('logout') }}">
              @csrf
              <button class="button button--ghost button--md" type="submit">Keluar</button>
            </form>
          </div>
        </div>
        <button class="button button--ghost button--md hamburger" aria-label="Menu navigasi" aria-controls="reporter-navigation" aria-expanded="false" type="button">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-menu" aria-hidden="true">
            <path d="M4 5h16"></path>
            <path d="M4 12h16"></path>
            <path d="M4 19h16"></path>
          </svg>
        </button>
      </header>
      <script>
        (() => {
          const button = document.querySelector(".reporter-navbar > .hamburger");
          const navigation = document.querySelector("#reporter-navigation");
          if (button && navigation) {
            button.addEventListener("click", () => {
              const isOpen = navigation.classList.toggle("is-open");
              button.setAttribute("aria-expanded", isOpen ? "true" : "false");
            });
          }

          const accountButton = document.querySelector("#reporter-account-button");
          const accountMenu = document.querySelector("#reporter-account-menu");
          if (accountButton && accountMenu) {
            accountButton.addEventListener("click", () => {
              const isOpen = accountButton.getAttribute("aria-expanded") !== "true";
              accountButton.setAttribute("aria-expanded", isOpen ? "true" : "false");
              accountMenu.hidden = !isOpen;
            });
            document.addEventListener("click", (event) => {
              if (!event.target.closest(".avatar-area")) {
                accountButton.setAttribute("aria-expanded", "false");
                accountMenu.hidden = true;
              }
            });
          }
        })();
      </script>
