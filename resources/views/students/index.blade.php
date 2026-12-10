@extends('layouts.app')
@section('title', 'Students')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0">Students</h1>
        <a href="{{ route('students.create') }}" class="btn btn-primary">+ Add Student</a>
    </div>

    <div class="mb-3">
        <input
            type="search"
            id="student-search"
            class="form-control"
            placeholder="Search students..."
        >
    </div>

    <div class="table-responsive">
        <table class="table table-striped align-middle">
            <thead>
                <tr>
                    <th>#</th><th>Name</th><th>Email</th><th>Phone</th><th>Date of birth</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody id="student-table-body">
                {{-- Students will be loaded using Fetch API --}}
            </tbody>
        </table>
    </div>

    <div id="student-pagination" class="d-flex justify-content-between align-items-center">
        <button type="button" id="student-previous" class="btn btn-outline-secondary" disabled>
            Previous
        </button>
        <span id="student-page">
            Page 1
        </span>
        <button type="button" id="student-next" class="btn btn-outline-secondary">
            Next
        </button>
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
            const response = await fetch(`/students/data?${params}`, {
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
                '<tr><td colspan="6" class="text-center text-danger">Something went wrong. Please try again.</td></tr>';
        }
    }

    function renderStudents(data) {
        let studentTableRows = '';

        if (data.students.length === 0) {
            studentTableRows = `
            <tr>
                <td colspan="6" class="text-center text-muted">No students found.</td>
            </tr>`;
            return studentTableRows;
        }

        data.students.forEach(student => {
            studentTableRows += `
            <tr>
                <td>${student.id}</td>
                <td>${escapeHtml(student.name)}</td>
                <td>${escapeHtml(student.email)}</td>
                <td>${escapeHtml(student.phone)}</td>
                <td>${formatDate(student.date_of_birth)}</td>
                <td class="text-end">
                    <a href="/students/${student.id}" class="btn btn-sm btn-info">View</a>
                    <a href="/students/${student.id}/edit" class="btn btn-sm btn-warning">Edit</a>
                    <form action="/students/${student.id}" method="POST" class="d-inline"
                          onsubmit="return confirm('Delete this student?');">
                        <input type="hidden" name="_token" value="${csrfToken}" autocomplete="off">
                        <input type="hidden" name="_method" value="DELETE">
                        <button class="btn btn-sm btn-danger">Delete</button>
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
@endsection