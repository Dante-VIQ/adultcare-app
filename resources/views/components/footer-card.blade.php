    <footer class="bg-navy py-12 border-t border-white/10">
        <div class="container mx-auto px-4">
            <div class="flex flex-col md:flex-row justify-between items-center">
                <div class="mb-8 md:mb-0">
                    <div class="flex items-center">
                        <div class="bg-white w-16 h-16 p-2 rounded-full flex mx-auto mr-3">
                            <img src="{{ asset('images/logoo.png') }}" alt="Logo"
                                class="object-cover w-auto h-16 rounded-2xl mr-3 ">
                        </div>
                        <div>
                            <h2 class="cormorant text-2xl font-bold text-white">Amazing Palace</h2>
                            <p class="text-xs font-semibold text-gold tracking-widest">ADULT FAMILY HOME</p>
                        </div>
                    </div>
                    <p class="text-gray-400 mt-4 max-w-md">
                        Providing exceptional adult care services in Auburn with compassion, expertise, and dignity.
                    </p>
                </div>

                <div class="text-center md:text-right">
                    <p class="text-gray-400 mb-4">&copy; 2026 Amazing Palace Adult Family Home. All rights reserved.</p>
                    <p class="text-gray-400 mb-4 text-sm"><a href="{{ url('/terms') }}" class="hover:text-gold transition">Terms of Use</a> <span aria-hidden="true">&middot;</span> <a href="{{ url('/privacy') }}" class="hover:text-gold transition">Privacy Policy</a></p>
                    {{-- <div class="flex space-x-4 justify-center md:justify-end">
                        <a href="#" class="w-10 h-10 bg-white/10 rounded-full flex items-center justify-center hover:bg-gold transition">
                            <i class="fab fa-facebook-f text-white"></i>
                        </a>
                        <a href="#" class="w-10 h-10 bg-white/10 rounded-full flex items-center justify-center hover:bg-gold transition">
                            <i class="fab fa-instagram text-white"></i>
                        </a>
                        <a href="#" class="w-10 h-10 bg-white/10 rounded-full flex items-center justify-center hover:bg-gold transition">
                            <i class="fab fa-linkedin-in text-white"></i>
                        </a>
                    </div> --}}
                </div>
            </div>

            <div class="mt-12 pt-8 border-t border-white/10 text-center text-gray-400 text-sm">
                <p>2638 26th pl SE, Auburn, WA 98002 | (206) 4889285 | amazingpalaceafh@gmail.com</p>
                <p class="mt-2">WA State License | Medicaid Provider</p>
            </div>
        </div>
    </footer>
