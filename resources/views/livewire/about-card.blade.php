<div>
    <div class="container-fluid page-header py-5 mb-5 wow fadeIn" data-wow-delay="0.1s">
        <div class="container py-5">
            <h1 class="display-3 text-white mb-3 animated slideInDown">About Us</h1>
            <nav aria-label="breadcrumb animated slideInDown">
                <ol class="breadcrumb text-uppercase mb-0">
                    <li class="breadcrumb-item"><a class="text-white" href="#">Home</a></li>
                    <li class="breadcrumb-item"><a class="text-white" href="#">Pages</a></li>
                    <li class="breadcrumb-item text-primary active" aria-current="page">About</li>
                </ol>
            </nav>
        </div>
    </div>
    <!-- Page Header End -->

    <!-- About Start -->
    <div class="container-xxl py-5">
        <div class="container">
            <div class="container mx-auto py-16">

                @if ($about)
                    <!-- Top Row: Images + Short Intro -->
                    <div class="grid lg:grid-cols-2 gap-10 items-start">
                        <!-- Images -->
                        <div class="flex flex-col items-end space-y-4">
                            <img loading="lazy" decoding="async" class="rounded-lg w-3/4 shadow-md"
                                src="{{ $about->image ? asset($about->image) : asset('images/senior transport.webp') }}"
                                alt="Senior Transport">

                            <img loading="lazy" decoding="async" class="rounded-lg w-1/2 shadow-md -mt-12 bg-white p-2"
                                src="{{ $about->photo ? asset($about->photo) : asset('images/medical van.webp') }}"
                                alt="Medical Van">
                        </div>

                        <!-- Structured Sections Below -->
                        <div class="mt-12 bg-white/80 backdrop-blur-md rounded-xl p-8 shadow-md">
                            <div class="text-gray-700 leading-relaxed space-y-6">
                                {{ $about->description }}
                            </div>
                        </div>
                    </div>
                @endif

            </div>

        </div>
    </div>
    <!-- About End -->

    @include('components.partials.appointment')
</div>
