@include('layout.header')

<div class="container">

    <h1 style="margin-top: 10px; font-size: 24px;">Add Commission</h1>

    <nav aria-label="breadcrumb" style="margin-bottom: 15px;">
        <ul style="list-style: none; display: flex; gap: 8px; padding: 0; margin: 0;">
            <li><a href="#">Master</a></li>
            <li>&gt;</li>
            <li><a href="#">Commission</a></li>
        </ul>
    </nav>

    <!-- Display Messages -->
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif


    <!-- Commission Data Table -->
    <div class="card mt-4">
        <div class="card-body">
            <h2>Commission Details</h2>
            <table id="commissionTable" class="table table-striped table-bordered">
                <thead>
                    <tr>
                        <th>S.no</th>
                        <th>Commission Percentage</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @php $no = 0; @endphp
                    @foreach ($commission as $item)
                        <tr>
                            <td>{{ ++$no }}</td>
                            <td>{{ ucfirst($item->commission_percentage) }}</td>
                            <td>
                                <!-- Edit Button -->
                                <a href="{{ route('commission.edit', $item->id) }}" class="btn btn-primary" ><img
                                        src="http://3.7.112.78/bespoke/public/editDelete/edit.png"
                                        style="width: 20px; height: 20px;filter: invert(1);"></a>

                                <!-- Delete Button with SweetAlert -->
                                <form action="{{ route('commission.delete', $item->id) }}" method="POST"
                                    class="delete-form d-inline" id="delete-form-{{ $item->id }}">
                                    @csrf
                                    {{-- @method('DELETE')
                                    <button type="button" class="btn btn-danger btn-sm delete-btn"
                                        onclick="confirmDelete({{ $item->id }})">Delete</button> --}}
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @include('layout.footer')

    <!-- Include DataTables and SweetAlert -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/jquery.dataTables.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        // Initialize DataTable
        $(document).ready(function() {
            $('#commissionTable').DataTable();
        });

        // Disable submit button on form submission
        document.getElementById('commissionForm').onsubmit = function() {
            const submitBtn = document.getElementById('submitBtn');
            submitBtn.disabled = true;
            submitBtn.innerText = 'Submitting...';
        };

        // SweetAlert Delete Confirmation
        function confirmDelete(id) {
            Swal.fire({
                title: 'Are you sure?',
                text: "You won't be able to revert this!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('delete-form-' + id).submit();
                }
            });
        }
    </script>
</div>
