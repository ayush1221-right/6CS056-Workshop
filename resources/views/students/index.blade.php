<x-layouts.app title="Students">
    <div class="mb-6 flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Students</h1>
            <p class="mt-1 text-sm text-gray-500">Browse, search and manage all students at the institute.</p>
        </div>
        <a href="{{ route('students.create') }}" class="inline-block cursor-pointer rounded-md bg-blue-600 px-4 py-2 text-center text-sm font-medium text-white hover:bg-blue-700">Add Student</a>
    </div>

    <div class="mb-4">
        <input type="search" id="student-search" placeholder="Search students..." aria-label="Search students"
               class="block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
    </div>

    <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[700px] text-left text-sm">
                <thead class="bg-gray-50 text-gray-500">
                    <tr>
                        <th class="px-4 py-3 font-semibold">#</th>
                        <th class="px-4 py-3 font-semibold">Name</th>
                        <th class="px-4 py-3 font-semibold">Email</th>
                        <th class="px-4 py-3 font-semibold">Phone</th>
                        <th class="px-4 py-3 font-semibold">Date of birth</th>
                        <th class="px-4 py-3 font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody id="student-table-body" class="divide-y divide-gray-200">
                    {{-- Students will be loaded using Fetch API --}}
                </tbody>
            </table>
        </div>
    </div>

    <div id="student-pagination" class="mt-4 flex items-center justify-between gap-2">
        <button type="button" id="student-previous" class="inline-block cursor-pointer rounded-md border border-gray-300 bg-white px-4 py-2 text-center text-sm font-medium text-gray-700 hover:bg-gray-100 disabled:cursor-not-allowed disabled:opacity-50" disabled>Previous</button>
        <span id="student-page" class="text-sm text-gray-500">Page 1</span>
        <button type="button" id="student-next" class="inline-block cursor-pointer rounded-md border border-gray-300 bg-white px-4 py-2 text-center text-sm font-medium text-gray-700 hover:bg-gray-100 disabled:cursor-not-allowed disabled:opacity-50">Next</button>
    </div>

    <script>
    const csrfToken = "{{ csrf_token() }}";

    let currentStudentPage = 1;
    let lastStudentPage = 1;
    let studentController = null;
    let studentTimeout;

    const studentTableBody = document.querySelector('#student-table-body');

    function escapeHtml(value) {
        const div = document.createElement('div');
        div.textContent = value ?? '';
        return div.innerHTML;
    }

    function formatDate(value) {
        if (!value) return '';
        const date = new Date(String(value).slice(0, 10) + 'T00:00:00');
        return date.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
    }

    async function loadStudents(page = 1) {
        // Abort the previous request
        if (studentController) {
            studentController.abort();
        }
        // Create a new AbortController
        studentController = new AbortController();

        // Get the current search value and build the URL
        const search = document.querySelector('#student-search').value;
        const params = new URLSearchParams({ search: search, page: page });

        try {
            const response = await fetch(`{{ url('/students/data') }}?${params}`, {
                headers: { 'Accept': 'application/json' },
                signal: studentController.signal
            });

            // Check whether the response was successful
            if (!response.ok) {
                throw new Error(`Server error: ${response.status}`);
            }

            const data = await response.json();

            // Render the students
            studentTableBody.innerHTML = renderStudents(data);

            // Update the pagination state and controls
            currentStudentPage = data.current_page;
            lastStudentPage = data.last_page;
            updateStudentPagination(currentStudentPage, lastStudentPage);
        } catch (error) {
            if (error.name === 'AbortError') {
                return;
            }
            studentTableBody.innerHTML =
                '<tr><td colspan="6" class="px-4 py-6 text-center text-red-600">Something went wrong. Please try again.</td></tr>';
        }
    }

    function renderStudents(data) {
        let studentTableRows = '';

        if (data.students.length === 0) {
            studentTableRows = `
            <tr>
                <td colspan="6" class="px-4 py-6 text-center text-gray-500">No students found.</td>
            </tr>`;
            return studentTableRows;
        }

        data.students.forEach(student => {
            studentTableRows += `
            <tr class="hover:bg-gray-50">
                <td class="whitespace-nowrap px-4 py-3">${student.id}</td>
                <td class="whitespace-nowrap px-4 py-3">${escapeHtml(student.name)}</td>
                <td class="whitespace-nowrap px-4 py-3">${escapeHtml(student.email)}</td>
                <td class="whitespace-nowrap px-4 py-3">${escapeHtml(student.phone)}</td>
                <td class="whitespace-nowrap px-4 py-3">${formatDate(student.date_of_birth)}</td>
                <td class="whitespace-nowrap px-4 py-3">
                    <a href="{{ url('/students') }}/${student.id}" class="mr-3 font-medium text-blue-600 hover:underline">View</a>
                    <a href="{{ url('/students') }}/${student.id}/edit" class="mr-3 font-medium text-blue-600 hover:underline">Edit</a>
                    <form action="{{ url('/students') }}/${student.id}" method="POST" class="inline"
                          onsubmit="return confirm('Delete this student?');">
                        <input type="hidden" name="_token" value="${csrfToken}" autocomplete="off">
                        <input type="hidden" name="_method" value="DELETE">
                        <button class="cursor-pointer rounded-md bg-blue-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-blue-700">Delete</button>
                    </form>
                </td>
            </tr>`;
        });

        return studentTableRows;
    }

    function updateStudentPagination(currentStudentPage, lastStudentPage) {
        const previousButton = document.querySelector('#student-previous');
        const nextButton = document.querySelector('#student-next');
        const pageLabel = document.querySelector('#student-page');

        // Disable Previous on the first page
        previousButton.disabled = currentStudentPage === 1;

        // Disable Next on the last page
        nextButton.disabled = currentStudentPage === lastStudentPage;

        // Display the current page
        pageLabel.textContent = `Page ${currentStudentPage}`;
    }

    // Initial page load
    document.addEventListener('DOMContentLoaded', function () {
        loadStudents(1);
    });

    // Next button
    document.querySelector('#student-next').addEventListener('click', function () {
        if (currentStudentPage < lastStudentPage) {
            loadStudents(currentStudentPage + 1);
        }
    });

    // Previous button
    document.querySelector('#student-previous').addEventListener('click', function () {
        if (currentStudentPage > 1) {
            loadStudents(currentStudentPage - 1);
        }
    });

    // Debounced search (always starts from page 1)
    document.querySelector('#student-search').addEventListener('input', function () {
        clearTimeout(studentTimeout);
        studentTimeout = setTimeout(() => {
            loadStudents(1);
        }, 400);
    });
    </script>
</x-layouts.app>
