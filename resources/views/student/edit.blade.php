<x-layouts.app title="Edit Student">
    <div class="mx-auto w-full max-w-2xl">
        <div class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm sm:p-8">
            <h1 class="text-2xl font-bold text-gray-900">Edit Student</h1>
            <p class="mt-2 text-sm text-gray-500">Update the selected student details.</p>

            <form action="{{ route('students.update', $student) }}" method="POST" class="mt-6">
                @csrf
                @method('PUT')
                <div class="space-y-5">
                    @include('student.form', ['student' => $student])
                </div>
                <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <a href="{{ route('students.show', $student) }}"
                       class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                        Cancel
                    </a>
                    <button type="submit"
                            class="cursor-pointer rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-700">
                        Update Student
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-layouts.app>