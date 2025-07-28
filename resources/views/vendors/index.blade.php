@include('layout.header')


<div class="container mt-4">

    <h1 style="margin-top: 10px; font-size: 24px;">Vendor List</h1>

    <nav aria-label="breadcrumb" style="margin-bottom: 15px;">
        <ul style="list-style: none; display: flex; gap: 8px; padding: 0; margin: 0;">
            <li style="display: inline;"><a href="#">Activity</a></li>
            <li style="display: inline;">&gt;</li>
            <li style="display: inline;"><a href="#">Vendor List</a></li>
        </ul>
    </nav>

    <div class="card">
        <div class="card-body">
            <form method="GET" action="{{ route('vendor.view') }}">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="from_date" class="form-label">From Date</label>
                        <input type="date" class="form-control" id="from_date" name="from_date" value="{{ request('from_date') }}">
                    </div>
                    <div class="col-md-4">
                        <label for="to_date" class="form-label">To Date</label>
                        <input type="date" class="form-control" id="to_date" name="to_date" value="{{ request('to_date') }}">
                    </div>
                    <div class="col-md-4">
                        <label for="approve_status" class="form-label">Approval Status</label>
                        <select class="form-select form-control" id="approve_status" name="approve_status">
                            <option value="">Select Status</option>
                            <option value="0" {{ request('approve_status') == '0' ? 'selected' : '' }}>Waiting for Approval</option>
                            <option value="1" {{ request('approve_status') == '1' ? 'selected' : '' }}>Approved</option>
                            <option value="2" {{ request('approve_status') == '2' ? 'selected' : '' }}>Declined</option>
                        </select>
                    </div>
                </div>

                <div class="row mt-4">
                    <div class="col-md-3 ms-auto">
                        <button type="submit" class="btn btn-primary w-100">Filter</button>
                    </div>
                </div>
            </form>
        </div>
    </div>


    <div class="modal fade" id="vendorDetailsModal" tabindex="-1" aria-labelledby="vendorDetailsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content rounded-3 shadow-lg">
                <div class="modal-header  text-white">
                    <h5 class="modal-title text-white" id="vendorDetailsModalLabel">Vendor Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-4">
                            <!-- Vendor Image with rounded corners -->
                            <img id="vendorImage" src="https://via.placeholder.com/150" class="img-fluid rounded-circle border shadow-sm" alt="Vendor Image">
                        </div>
                        <div class="col-md-8">
                            <p><strong>Shop Name:</strong> <span id="vendorShopName" class="fw-bold"></span></p>
                            <p><strong>Username:</strong> <span id="vendorUsername" class="text-muted"></span></p>
                            <p><strong>Email:</strong> <span id="vendorEmail" class="text-muted"></span></p>
                            <p><strong>Mobile:</strong> <span id="vendorMobile" class="text-muted"></span></p>
                            <p><strong>Address:</strong> <span id="vendorAddress" class="text-muted"></span></p>
                            <p><strong>Pincode:</strong> <span id="vendorPincode" class="text-muted"></span></p>
                            <p><strong>Is customize:</strong> <span id="vendorType" class="text-muted"></span></p>
                            <p><strong>GST No:</strong> <span id="vendorGst" class="text-muted"></span></p>
                            <p><strong>PAN No:</strong> <span id="vendorPan" class="text-muted"></span></p>
                            <p><strong>Description:</strong> <span id="vendorDescription" class="text-muted"></span></p>
                            <p><strong>In designer:</strong> <span id="designer" class="text-muted"></span></p>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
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

    @if (isset($vendors) && $vendors->isNotEmpty())
    <div class="card" style="margin-top: 20px;">
        <div class="card-body">
            <div style="overflow-x: auto;scrollbar-color: #888 #f1f1f1;">
                <table id="bannersTable" class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th>Vendor Name</th>
                            <th>Email</th>
                            <th>Mobile</th>
                            <th>Approval Status</th>
                            <th>Title</th>
                            <th>Rating</th>
                            <th>Decline Remarks</th>
                            <th>Created At</th>
                            <th>Actions</th>
                            <th>View</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($vendors as $vendor)
                        <tr>
                            <td>{{ $vendor->username }}</td>
                            <td>{{ $vendor->email }}</td>
                            <td>{{ $vendor->mobile_no }}</td>
                            <td>
                                @if ($vendor->approval_status == 0)
                                <button class="btn btn-success btn-sm update-status-btn" data-id="{{ $vendor->id }}" data-status="1">Approve</button>
                                <button class="btn btn-warning btn-sm update-status-btn" data-id="{{ $vendor->id }}" data-status="2">Decline</button>
                                @elseif ($vendor->approval_status == 1)
                                Approved
                                @else
                                Declined
                                @endif
                            </td>
                            <td>{{ $vendor->title }}</td>
                            <td>{{ $vendor->rating }}</td>
                            <td>{{ $vendor->decline_remarks }}</td>
                            <td>{{ $vendor->created_at }}</td>
                            <td style="text-align: center;">
                                <div style="display: flex; align-items: center; gap: 10px; justify-content: center;">
                                    <a href="{{ route('vendor.edit', $vendor->id) }}" class="btn btn-primary" style="display: flex; align-items: center;">
                                        <img src="http://3.7.112.78/bespoke/public/editDelete/edit.png" style="width: 20px; height: 20px;filter: invert(1);">
                                    </a>
                            
                                    <button class="delete-btn btn btn-primary" style="display: flex; align-items: center;" data-id="{{ $vendor->id }}">
                                        <img src="http://3.7.112.78/bespoke/public/editDelete/trash.png" style="width: 20px; height: 20px;filter: invert(1);">
                                    </button>
                                </div>
                            
                                <form id="delete-form-{{ $vendor->id }}" action="{{ route('vendor.delete', $vendor->id) }}" method="POST" style="display: none;">
                                    @csrf
                                    @method('DELETE')
                                </form>
                            </td>
                            
                            <td>
                                <button class="btn btn-primary btn-sm view-vendor-btn" data-id="{{ $vendor->id }}">View</button>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @else
    <p class="text-center mt-4">No records found.</p>
    @endif
</div>

@include('layout.footer')

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>


<!-- Include Bootstrap JS (ensure this is AFTER jQuery) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>

<script>
    $(document).ready(function() {
        $('#bannersTable').DataTable();

        // SweetAlert confirmation for delete
        $('.delete-btn').on('click', function() {
            const id = $(this).data('id');
            Swal.fire({
                title: 'Are you sure?',
                text: "This action cannot be undone!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $(`#delete-form-${id}`).submit();
                }
            });
        });
    });
</script>
<script>
    $(document).ready(function() {


        $('.update-status-btn').on('click', function() {
            const vendorId = $(this).data('id');
            const status = $(this).data('status');
            const actionText = status == 1 ? 'approve' : 'decline';

            if (status == 1) { // Approval case - show input fields
                Swal.fire({
                    title: `Are you sure you want to ${actionText} this vendor?`,
                    html: `
            <div style="text-align: left; display: flex; flex-direction: column; gap: 10px;">
                <label for="approvalTitle" style="font-weight: bold;">Title:</label>
                <input type="text" id="approvalTitle" class="swal2-input" placeholder="Enter title" style="width: 90%;">

                <label for="approvalRating" style="font-weight: bold;">Rating (1-5):</label>
                <input type="number" id="approvalRating" class="swal2-input" placeholder="Enter rating" min="1" max="5" step="any" style="width: 120px;">
            </div>
            `,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: `Yes, ${actionText}!`,
                    preConfirm: () => {
                        const title = document.getElementById('approvalTitle').value.trim();
                        const rating = document.getElementById('approvalRating').value.trim();

                        if (!title) {
                            Swal.showValidationMessage('Title is required.');
                            return false;
                        }

                        if (!rating || isNaN(rating) || rating < 1 || rating > 5) {
                            Swal.showValidationMessage('Rating must be between 1 and 5, including decimals.');
                            return false;
                        }

                        return {
                            title,
                            rating
                        };
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: "{{ route('vendor.updateStatus') }}",
                            method: "POST",
                            data: {
                                _token: "{{ csrf_token() }}",
                                id: vendorId,
                                approval_status: status,
                                title: result.value.title,
                                rating: result.value.rating
                            },
                            success: function(response) {
                                Swal.fire('Success', response.message, 'success').then(() => {
                                    location.reload();
                                });
                            },
                            error: function(xhr) {
                                Swal.fire('Error', xhr.responseJSON?.message || 'Something went wrong!', 'error');
                            },
                        });
                    }
                });
            } else { // Decline case - show textarea for decline remarks
                Swal.fire({
                    title: `Are you sure you want to ${actionText} this vendor?`,
                    html: `
            <div style="text-align: left; display: flex; flex-direction: column; gap: 10px;">
                <label for="declineRemarks" style="font-weight: bold;">Remarks:</label>
                <textarea id="declineRemarks" class="swal2-input" placeholder="Enter remarks for declining" style="width: 90%; height: 80px;"></textarea>
            </div>
            `,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: `Yes, ${actionText}!`,
                    preConfirm: () => {
                        const declineRemarks = document.getElementById('declineRemarks').value.trim();

                        if (!declineRemarks) {
                            Swal.showValidationMessage('Remarks are required for declining.');
                            return false;
                        }

                        return {
                            decline_remarks: declineRemarks // Use "decline_remarks" here for the backend
                        };
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: "{{ route('vendor.updateStatus') }}",
                            method: "POST",
                            data: {
                                _token: "{{ csrf_token() }}",
                                id: vendorId,
                                approval_status: status,
                                decline_remarks: result.value.decline_remarks // Send decline_remarks
                            },
                            success: function(response) {
                                Swal.fire('Success', response.message, 'success').then(() => {
                                    location.reload();
                                });
                            },
                            error: function(xhr) {
                                Swal.fire('Error', xhr.responseJSON?.message || 'Something went wrong!', 'error');
                            },
                        });
                    }
                });
            }
        });
        // Delete vendor
        $('.delete-btn').on('click', function() {
            const id = $(this).data('id');
            Swal.fire({
                title: 'Are you sure?',
                text: "This action cannot be undone!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, delete it!',
            }).then((result) => {
                if (result.isConfirmed) {
                    $(`#delete-form-${id}`).submit();
                }
            });
        });
    });

 
 
 
    $(document).on('click', '.view-vendor-btn', function() {
        var vendorId = $(this).data('id');
        var url = '/bespoke/public/vendor/details/' + vendorId;

        $.ajax({
            url: url,
            type: 'GET',
            success: function(response) {
                if (response.success) {
                    // Populate modal fields
                    $('#vendorShopName').text(response.vendor.shop_name || 'N/A');
                    $('#vendorUsername').text(response.vendor.username || 'N/A');
                    $('#vendorEmail').text(response.vendor.email || 'N/A');
                    $('#vendorMobile').text(response.vendor.mobile_no || 'N/A');
                    $('#vendorAddress').text(response.vendor.address || 'N/A');
                    $('#vendorPincode').text(response.vendor.pincode || 'N/A');
                    $('#vendorType').text(response.vendor.is_customization === '0' ? 'No' : (response.vendor.is_customization === '1' ? 'Yes' : 'N/A'));
                    $('#designer').text(response.vendor.is_customization === '0' ? 'No' : (response.vendor.is_customization === '1' ? 'Yes' : 'N/A'));
                    $('#vendorGst').text(response.vendor.gst_no || 'N/A');
                    $('#vendorPan').text(response.vendor.pan_no || 'N/A');
                    $('#vendorDescription').text(response.vendor.description || 'N/A');

                    // Handle vendor image
                    var vendorImage = "http://3.7.112.78/bespoke/public/" + response.vendor.img_path || 'https://via.placeholder.com/150';
                    $('#vendorImage').attr('src', vendorImage);

                    // Show the modal
                    var modal = new bootstrap.Modal(document.getElementById('vendorDetailsModal'));
                    modal.show();
                } else {
                    alert('Failed to fetch vendor details.');
                }
            },
            error: function(xhr, status, error) {
                console.error('Error fetching vendor details:', error);
            }
        });
    });


    $(".btn-close, .btn-secondary").click(function () {
            $("#vendorDetailsModal").removeClass("show").hide();
            $(".modal-backdrop").remove(); // Remove the background overlay
        });

</script>