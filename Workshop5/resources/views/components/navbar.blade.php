
<nav class="navbar" style="display: flex; justify-content: space-between; align-items: center; padding: 15px 25px;">

    <a href="{{ url('/') }}" class="brand">
        Training Institute
    </a>

    <div style="display: flex; align-items: center; gap: 20px;">

        @guest
            <a href="{{ route('login') }}">
                Login
            </a>

            <a href="{{ route('register') }}">
                Register
            </a>
        @endguest

        @auth
            <a href="{{ route('students.index') }}">
                Students
            </a>

            <a href="{{ route('courses.index') }}">
                Courses
            </a>

            <form method="POST"
                  action="{{ route('logout') }}"
                  style="display: inline; margin: 0;">
                @csrf

                <button type="submit"
                        style="cursor: pointer; padding: 8px 14px;">
                    Logout
                </button>
            </form>
        @endauth

    </div>

</nav>
