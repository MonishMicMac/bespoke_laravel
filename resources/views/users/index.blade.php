@include('layout.header')

<div class="container mt-4">


    <h1 style="margin-top: 10px; font-size: 24px;">Users List</h1>

    <nav aria-label="breadcrumb" style="margin-bottom: 15px;">
        <ul style="list-style: none; display: flex; gap: 8px; padding: 0; margin: 0;">
            <li style="display: inline;"><a href="#">Activity</a></li>
            <li style="display: inline;">&gt;</li>
            <li style="display: inline;"><a href="#">Users List</a></li>
        </ul>
    </nav>

    <div class="card">
        <div class="card-body">
            <form method="GET" action="{{ route('user.view') }}">
                <div class="row">
                    <!-- From Date -->
                    <div class="col-md-6">
                        <label for="from_date" class="form-label">From Date</label>
                        <input type="date" class="form-control" id="from_date" name="from_date"
                            value="{{ request('from_date') }}">
                    </div>

                    <!-- To Date -->
                    <div class="col-md-6">
                        <label for="to_date" class="form-label">To Date</label>
                        <input type="date" class="form-control" id="to_date" name="to_date"
                            value="{{ request('to_date') }}">
                    </div>

                </div>

                <div class="row mt-4">
                    <!-- Submit Button -->
                    <div class="col-md-3 ms-auto">
                        <button type="submit" class="btn btn-primary w-100">Filter</button>
                    </div>
                </div>
            </form>
        </div>
    </div>


    @if ($errors->any())
        <div class="alert alert-danger">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Modal -->
    <div class="modal fade" id="userDetailsModal" tabindex="-1" aria-labelledby="userDetailsModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="userDetailsModalLabel">User Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <!-- User details will be dynamically populated here -->
                    <div id="userDetailsContent">
                        <!-- Example structure -->
                        <p><strong>Username:</strong> <span id="username"></span></p>
                        <p><strong>Email:</strong> <span id="email"></span></p>
                        <p><strong>Mobile:</strong> <span id="mobile"></span></p>
                        <p><strong>Address:</strong> <span id="address"></span></p>
                        <p><strong>Pincode:</strong> <span id="pincode"></span></p>
                        <p><strong>Created At:</strong> <span id="created_at"></span></p>

                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-close btn btn-primary" data-bs-dismiss="modal" aria-label="Close">Close</button>

                </div>
            </div>
        </div>
    </div>

    @if (isset($users) && $users->isNotEmpty())
        <div class="card">
            <div class="card-body">
                <table id="bannersTable" class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th>Sno</th> <!-- Serial Number Column -->
                            <th>Vendor Name</th>
                            <th>Email</th>
                            <th>Mobile</th>
                            <th>Created At</th>
                            <th>Actions</th>
                            <th>View</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $user)
                            <tr>
                                <td>{{ $loop->iteration }}</td> <!-- Serial Number -->
                                <td>{{ $user->username }}</td>
                                <td>{{ $user->email }}</td>
                                <td>{{ $user->mobile }}</td>
                                <td>{{ $user->created_at }}</td>
                                <td>
                                <div style="display: flex; align-items: center; gap: 10px; justify-content: center;">
                                    <a href="{{ route('user.edit', $user->id) }}" class="btn btn-primary">
                                        <img src="http://3.7.112.78/bespoke/public/editDelete/edit.png"
                                            style="width: 20px; height: 20px;filter: invert(1);">
                                    </a>

                                    <form action="{{ route('user.delete', $user->id) }}" method="POST"
                                        class="delete-form" style="display:inline-block;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button" class="delete-btn btn btn-primary">
                                            <img src="http://3.7.112.78/bespoke/public/editDelete/trash.png"
                                                style="width: 20px; height: 20px;filter: invert(1);">
                                        </button>
                                    </form>
                                    </div>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-primary view-details"
                                        data-user-id="{{ $user->id }}">View Details</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <p class="text-center mt-4">No records found.</p>
    @endif

</div>
@include('layout.footer')

<script>
    $(document).ready(function() {
        $('#bannersTable').DataTable();
    });
</script>

<script>
    $(document).ready(function() {
        // Handle "View Details" button click



        $('.view-details').on('click', function() {
            var userId = $(this).data('user-id'); // Get the user ID from the button

            // Fetch user details via AJAX
            $.ajax({
                url: '/bespoke/public/user/details/' + userId, // Replace with your route
                method: 'GET',
                success: function(response) {
                    // Populate the modal with user details
                    $('#username').text(response.username);
                    $('#email').text(response.email);
                    $('#mobile').text(response.mobile);
                    $('#address').text(response.address);
                    $('#pincode').text(response.pincode);
                    $('#created_at').text(response.created_at);

                    // Show the modal using Bootstrap 5's Modal class
                    var modal = new bootstrap.Modal(document.getElementById(
                        'userDetailsModal'));
                    modal.show();
                },
                error: function(xhr) {
                    console.error('Error fetching user details:', xhr.responseText);
                }
            });


        });


    });
</script>
<!-- Include SweetAlert2 (Make sure this is included in your project) -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    // SweetAlert2 confirmation for delete action
    $(document).on('click', '.delete-btn', function(event) {
        event.preventDefault(); // Prevent default form submission
        const form = $(this).closest('.delete-form');

        // Use Swal.fire() instead of swal()
        Swal.fire({
            title: "Are you sure?",
            text: "This user will be deleted permanently!",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#d33",
            cancelButtonColor: "#3085d6",
            confirmButtonText: "Yes, delete it!"
        }).then((result) => {
            if (result.isConfirmed) {
                form.submit();
            }
        });
    });
</script>
