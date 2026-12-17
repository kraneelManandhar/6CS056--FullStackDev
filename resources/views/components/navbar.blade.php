<nav class="bg-gray-900 text-white">
    <div class="mx-auto flex w-full max-w-7xl flex-col gap-3 px-4 py-4 sm:px-6 md:flex-row md:items-center md:justify-between md:gap-6 lg:px-8">
        <span class="text-lg font-semibold tracking-wide">Training Institute</span>

        <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center sm:gap-3">
            @guest
                <a href="{{ route('register') }}"
                   class="rounded-md px-3 py-2 text-sm font-medium hover:bg-gray-800 {{ request()->routeIs('register') ? 'bg-gray-800 text-white' : 'text-gray-200' }}">
                    Register
                </a>
                <a href="{{ route('login') }}"
                   class="rounded-md px-3 py-2 text-sm font-medium hover:bg-gray-800 {{ request()->routeIs('login') ? 'bg-gray-800 text-white' : 'text-gray-200' }}">
                    Login
                </a>
            @endguest

            @auth
                <a href="{{ route('courses.index') }}"
                   class="rounded-md px-3 py-2 text-sm font-medium hover:bg-gray-800 {{ request()->routeIs('courses.*') ? 'bg-gray-800 text-white' : 'text-gray-200' }}">
                    Courses
                </a>
                <a href="{{ route('students.index') }}"
                   class="rounded-md px-3 py-2 text-sm font-medium hover:bg-gray-800 {{ request()->routeIs('students.*') ? 'bg-gray-800 text-white' : 'text-gray-200' }}">
                    Students
                </a>

                <form method="POST" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button type="submit"
                            class="cursor-pointer rounded-md px-3 py-2 text-sm font-medium text-gray-200 hover:bg-gray-800 hover:text-white">
                        Log Out
                    </button>
                </form>
            @endauth
        </div>
    </div>
</nav>