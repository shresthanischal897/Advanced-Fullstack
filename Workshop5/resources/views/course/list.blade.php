
<x-layouts.app title="Courses">

    <h1>Courses</h1>

    <p>
        <a href="{{ route('courses.create') }}" class="btn">
            Create Course
        </a>
    </p>

    {{-- Workshop 5: Course Search --}}
    <div class="form-group">
        <label for="course-search">Search Courses</label>

        <input
            type="search"
            id="course-search"
            placeholder="Search by course name..."
            autocomplete="off"
        >
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Description</th>
                <th>Duration</th>
                <th>Fee</th>
                <th>Difficulty</th>
                <th>Active</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody id="course-results">
            @forelse($courses as $course)
                <tr>
                    <td>{{ $course->id }}</td>
                    <td>{{ $course->name }}</td>
                    <td>{{ $course->description }}</td>
                    <td>{{ $course->duration }} weeks</td>
                    <td>{{ number_format($course->fee, 2) }}</td>
                    <td>{{ $course->difficulty }}</td>
                    <td>{{ $course->is_active ? 'Yes' : 'No' }}</td>

                    <td class="actions">
                        <a href="{{ route('courses.show', $course) }}">View</a>
                        <a href="{{ route('courses.edit', $course) }}">Edit</a>

                        <x-delete-form
                            :action="route('courses.destroy', $course)"
                        />
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8">No courses found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- Workshop 5: Fetch API, Debouncing and AbortController --}}
    <script>
        const searchInput = document.querySelector('#course-search');
        const courseResults = document.querySelector('#course-results');

        const searchUrl = @json(route('courses.search'));
        const csrfToken = @json(csrf_token());

        let searchTimeout;
        let courseController = null;

        function buildTableRow(course) {
            const row = document.createElement('tr');

            const values = [
                course.id,
                course.name,
                course.description,
                course.duration + ' weeks',
                Number(course.fee).toFixed(2),
                course.difficulty,
                course.is_active ? 'Yes' : 'No'
            ];

            values.forEach(value => {
                const cell = document.createElement('td');
                cell.textContent = value ?? '';
                row.appendChild(cell);
            });

            const actions = document.createElement('td');
            actions.className = 'actions';

            const viewLink = document.createElement('a');
            viewLink.href = '/courses/' + course.id;
            viewLink.textContent = 'View';

            const editLink = document.createElement('a');
            editLink.href = '/courses/' + course.id + '/edit';
            editLink.textContent = 'Edit';

            const deleteForm = document.createElement('form');
            deleteForm.method = 'POST';
            deleteForm.action = '/courses/' + course.id;
            deleteForm.style.display = 'inline';

            const tokenInput = document.createElement('input');
            tokenInput.type = 'hidden';
            tokenInput.name = '_token';
            tokenInput.value = csrfToken;

            const methodInput = document.createElement('input');
            methodInput.type = 'hidden';
            methodInput.name = '_method';
            methodInput.value = 'DELETE';

            const deleteButton = document.createElement('button');
            deleteButton.type = 'submit';
            deleteButton.className = 'btn';
            deleteButton.textContent = 'Delete';

            deleteForm.addEventListener('submit', function(event) {
                if (!confirm('Are you sure you want to delete this record?')) {
                    event.preventDefault();
                }
            });

            deleteForm.append(tokenInput, methodInput, deleteButton);
            actions.append(viewLink, editLink, deleteForm);
            row.appendChild(actions);

            return row;
        }

        async function searchCourses(search) {
            // Cancel the previous request
            if (courseController) {
                courseController.abort();
            }

            courseController = new AbortController();

            const params = new URLSearchParams({
                search: search
            });

            const url = searchUrl + '?' + params.toString();

            try {
                const response = await fetch(url, {
                    signal: courseController.signal,
                    headers: {
                        'Accept': 'application/json'
                    }
                });

                if (!response.ok) {
                    throw new Error('Server returned ' + response.status);
                }

                const courses = await response.json();

                courseResults.replaceChildren();

                if (courses.length === 0) {
                    const row = document.createElement('tr');
                    const cell = document.createElement('td');

                    cell.colSpan = 8;
                    cell.textContent = 'No courses found.';

                    row.appendChild(cell);
                    courseResults.appendChild(row);
                    return;
                }

                courses.forEach(course => {
                    courseResults.appendChild(buildTableRow(course));
                });

            } catch (error) {
                if (error.name === 'AbortError') {
                    return;
                }

                console.error('Course search error:', error);

                const row = document.createElement('tr');
                const cell = document.createElement('td');

                cell.colSpan = 8;
                cell.textContent = 'Unable to load courses.';

                row.appendChild(cell);
                courseResults.replaceChildren(row);
            }
        }

        // Debouncing: wait 300ms after typing
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);

            // Cancel any ongoing search immediately
            if (courseController) {
                courseController.abort();
            }

            searchTimeout = setTimeout(() => {
                searchCourses(searchInput.value);
            }, 300);
        });
    </script>

</x-layouts.app>
