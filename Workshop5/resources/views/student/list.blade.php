
<x-layouts.app title="Students">

    <h1>Students</h1>

    <p>
        <a href="{{ route('students.create') }}" class="btn">
            Create Student
        </a>
    </p>

    {{-- Workshop 5: Student Search --}}
    <div class="form-group">
        <label for="student-search">Search Students</label>

        <input
            type="search"
            id="student-search"
            placeholder="Search students..."
            autocomplete="off"
        >
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Actions</th>
            </tr>
        </thead>

        {{-- Students are loaded using Fetch API --}}
        <tbody id="student-table-body">
        </tbody>
    </table>

    {{-- Workshop 5: Pagination --}}
    <div id="student-pagination"
         style="margin-top: 20px; display: flex; gap: 15px; align-items: center;">

        <button type="button"
                id="student-previous"
                class="btn"
                disabled>
            Previous
        </button>

        <span id="student-page">Page 1</span>

        <button type="button"
                id="student-next"
                class="btn"
                disabled>
            Next
        </button>
    </div>

    <script>
        const studentSearch = document.querySelector('#student-search');
        const studentTableBody = document.querySelector('#student-table-body');

        const studentDataUrl = @json(route('students.data'));
        const csrfToken = @json(csrf_token());

        let currentStudentPage = 1;
        let lastStudentPage = 1;
        let studentController = null;
        let studentSearchTimeout = null;

        function renderStudents(data) {
            studentTableBody.replaceChildren();

            if (data.students.length === 0) {
                const row = document.createElement('tr');
                const cell = document.createElement('td');

                cell.colSpan = 5;
                cell.textContent = 'No students found.';

                row.appendChild(cell);
                studentTableBody.appendChild(row);
                return;
            }

            data.students.forEach(student => {
                const row = document.createElement('tr');

                const values = [
                    student.id,
                    student.name,
                    student.email,
                    student.phone
                ];

                values.forEach(value => {
                    const cell = document.createElement('td');
                    cell.textContent = value ?? '';
                    row.appendChild(cell);
                });

                const actions = document.createElement('td');
                actions.className = 'actions';

                const viewLink = document.createElement('a');
                viewLink.href = '/students/' + student.id;
                viewLink.textContent = 'View';

                const editLink = document.createElement('a');
                editLink.href = '/students/' + student.id + '/edit';
                editLink.textContent = 'Edit';

                const deleteForm = document.createElement('form');
                deleteForm.method = 'POST';
                deleteForm.action = '/students/' + student.id;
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

                studentTableBody.appendChild(row);
            });
        }

        function updateStudentPagination(currentPage, lastPage) {
            document.querySelector('#student-previous').disabled =
                currentPage <= 1;

            document.querySelector('#student-next').disabled =
                currentPage >= lastPage;

            document.querySelector('#student-page').textContent =
                `Page ${currentPage} of ${lastPage}`;
        }

        async function loadStudents(page = 1) {
            if (studentController) {
                studentController.abort();
            }

            studentController = new AbortController();
            const controller = studentController;

            const params = new URLSearchParams({
                search: studentSearch.value,
                page: page
            });

            const url = studentDataUrl + '?' + params.toString();

            try {
                const response = await fetch(url, {
                    signal: controller.signal,
                    headers: {
                        'Accept': 'application/json'
                    }
                });

                if (!response.ok) {
                    throw new Error('Server returned ' + response.status);
                }

                const data = await response.json();

                if (controller.signal.aborted) {
                    return;
                }

                renderStudents(data);

                currentStudentPage = data.current_page;
                lastStudentPage = data.last_page;

                updateStudentPagination(
                    currentStudentPage,
                    lastStudentPage
                );

            } catch (error) {
                if (error.name === 'AbortError') {
                    return;
                }

                console.error('Student loading error:', error);

                studentTableBody.innerHTML =
                    '<tr><td colspan="5">Unable to load students.</td></tr>';

                document.querySelector('#student-previous').disabled = true;
                document.querySelector('#student-next').disabled = true;
            }
        }

        // Load first page when the page opens
        document.addEventListener('DOMContentLoaded', function() {
            loadStudents(1);
        });

        // Next button
        document.querySelector('#student-next')
            .addEventListener('click', function() {
                if (currentStudentPage < lastStudentPage) {
                    loadStudents(currentStudentPage + 1);
                }
            });

        // Previous button
        document.querySelector('#student-previous')
            .addEventListener('click', function() {
                if (currentStudentPage > 1) {
                    loadStudents(currentStudentPage - 1);
                }
            });

        // Debounced search
        studentSearch.addEventListener('input', function() {
            clearTimeout(studentSearchTimeout);

            if (studentController) {
                studentController.abort();
            }

            studentSearchTimeout = setTimeout(function() {
                loadStudents(1);
            }, 300);
        });
    </script>

</x-layouts.app>
