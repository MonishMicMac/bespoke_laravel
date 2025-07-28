<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="description" content="Theta is a bootstrap & laravel admin dashboard template">
    <meta name="keywords" content="admin, admin dashboard, admin panel, admin template, analytics, bootstrap 4, crm, laravel admin, responsive, sass support, ui kits">
    <meta name="author" content="Themesbox17">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">

    <!-- Fevicon -->

    <!-- Start css -->
    <!-- Switchery css -->
    <link href="{{ asset('assets/plugins/switchery/switchery.min.css') }}" rel="stylesheet">
    <!-- jvectormap css -->
    <link href="{{ asset('assets/plugins/jvectormap/jquery-jvectormap-2.0.2.css') }}" rel="stylesheet">
    <!-- Datepicker css -->
    <link href="{{ asset('assets/plugins/datepicker/datepicker.min.css') }}" rel="stylesheet" type="text/css">
    <link href="{{ asset('assets/css/bootstrap.min.css') }}" rel="stylesheet" type="text/css">
    <link href="{{ asset('assets/css/icons.css') }}" rel="stylesheet" type="text/css">
    <link href="{{ asset('assets/css/flag-icon.min.css') }}" rel="stylesheet" type="text/css">
    <link href="{{ asset('assets/css/style.css') }}" rel="stylesheet" type="text/css">

    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

    <!-- End css -->
    <style>
        /* Change the alternating row color in DataTable */
        #bannersTable tbody tr:nth-child(odd) {
            background-color: #FFDDE1 !important;
            /* Set your custom pink shade */
        }

        #bannersTable tbody tr:nth-child(even) {
            background-color: #FFFFFF !important;
            /* Keep white for even rows */
        }
         /* Change the alternating row color in DataTable */
         #usersTable tbody tr:nth-child(odd) {
            background-color: #FFDDE1 !important;
            /* Set your custom pink shade */
        }

        #usersTable tbody tr:nth-child(even) {
            background-color: #FFFFFF !important;
            /* Keep white for even rows */
        }
         /* Change the alternating row color in DataTable */
         #commissionTable tbody tr:nth-child(odd) {
            background-color: #FFDDE1 !important;
            /* Set your custom pink shade */
        }

        #commissionTable tbody tr:nth-child(even) {
            background-color: #FFFFFF !important;
            /* Keep white for even rows */
        }
        /* Change the alternating row color in DataTable */
        #spotlightTable tbody tr:nth-child(odd) {
            background-color: #FFDDE1 !important;
            /* Set your custom pink shade */
        }

        #spotlightTable tbody tr:nth-child(even) {
            background-color: #FFFFFF !important;
            /* Keep white for even rows */
        }
          /* Change the alternating row color in DataTable */
        #DesignerTable tbody tr:nth-child(odd) {
            background-color: #FFDDE1 !important;
            /* Set your custom pink shade */
        }

        #DesignerTable tbody tr:nth-child(even) {
            background-color: #FFFFFF !important;
            /* Keep white for even rows */
        }
         /* Change the alternating row color in DataTable */
         #DesignerTable tbody tr:nth-child(odd) {
            background-color: #FFDDE1 !important;
            /* Set your custom pink shade */
        }

        #DesignerTable tbody tr:nth-child(even) {
            background-color: #FFFFFF !important;
            /* Keep white for even rows */
        }
        /* Change the alternating row color in DataTable */
        #productTable tbody tr:nth-child(odd) {
            background-color: #FFDDE1 !important;
            /* Set your custom pink shade */
        }

        #productTable tbody tr:nth-child(even) {
            background-color: #FFFFFF !important;
            /* Keep white for even rows */
        }
        /* Change the alternating row color in DataTable */
        #OrdersTable tbody tr:nth-child(odd) {
            background-color: #FFDDE1 !important;
            /* Set your custom pink shade */
        }

        #OrdersTable tbody tr:nth-child(even) {
            background-color: #FFFFFF !important;
            /* Keep white for even rows */
        }
         /* Change the alternating row color in DataTable */
         #addonsTable tbody tr:nth-child(odd) {
            background-color: #FFDDE1 !important;
            /* Set your custom pink shade */
        }

        #addonsTable tbody tr:nth-child(even) {
            background-color: #FFFFFF !important;
            /* Keep white for even rows */
        }
        /* Change the alternating row color in DataTable */
        #sizesTable tbody tr:nth-child(odd) {
            background-color: #FFDDE1 !important;
            /* Set your custom pink shade */
        }

        #sizesTable tbody tr:nth-child(even) {
            background-color: #FFFFFF !important;
            /* Keep white for even rows */
        }
        /* Change the alternating row color in DataTable */
        #materialsTable tbody tr:nth-child(odd) {
            background-color: #FFDDE1 !important;
            /* Set your custom pink shade */
        }

        #materialsTable tbody tr:nth-child(even) {
            background-color: #FFFFFF !important;
            /* Keep white for even rows */
        }
        /* Change the alternating row color in DataTable */
        #infoTable tbody tr:nth-child(odd) {
            background-color: #FFDDE1 !important;
            /* Set your custom pink shade */
        }

        #infoTable tbody tr:nth-child(even) {
            background-color: #FFFFFF !important;
            /* Keep white for even rows */
        }
        

        
    </style>
</head>

<body class="vertical-layout">


    <!-- Start Infobar Setting Sidebar -->


    <div class="infobar-settings-sidebar-overlay"></div>
    <!-- End Infobar Setting Sidebar -->

    <!-- Start Containerbar -->
    <div id="containerbar">
        <!-- Start Leftbar -->
        <div class="leftbar" style="background-color: #F8BBD0;">
            <!-- Start Sidebar -->
            <div class="sidebar">
                @include('layout.sidebar')
            </div>

        </div>
        <!-- End Leftbar -->
        <!-- Start Rightbar -->
        <div class="rightbar" style="background-color: #FFF5F7;">
            <!-- Start Topbar Mobile -->
            <div class="topbar-mobile">
                <div class="row align-items-center">
                    <div class="col-md-12">
                        <div class="mobile-logobar">
                            <a href="index.html" class="mobile-logo"><img src="assets/images/logo.svg" class="img-fluid" alt="logo"></a>
                        </div>
                        <div class="mobile-togglebar">
                            <ul class="list-inline mb-0">
                                <li class="list-inline-item">
                                    <div class="topbar-toggle-icon">
                                        <a class="topbar-toggle-hamburger" href="javascript:void();">
                                            <img src="assets/images/svg-icon/horizontal.svg" class="img-fluid menu-hamburger-horizontal" alt="horizontal">
                                            <img src="assets/images/svg-icon/verticle.svg" class="img-fluid menu-hamburger-vertical" alt="verticle">
                                        </a>
                                    </div>
                                </li>
                                <li class="list-inline-item">
                                    <div class="menubar">
                                        <a class="menu-hamburger" href="javascript:void();">
                                            <img src="assets/images/svg-icon/collapse.svg" class="img-fluid menu-hamburger-collapse" alt="collapse">
                                            <img src="assets/images/svg-icon/close.svg" class="img-fluid menu-hamburger-close" alt="close">
                                        </a>
                                    </div>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Start Topbar -->
            <div class="topbar" style="background-color: #FFDDE1;">
                <!-- Start row -->
                <div class="row align-items-center">
                    <!-- Start col -->
                    <div class="col-md-12 align-self-center">
                        <div class="togglebar">
                            <ul class="list-inline mb-0">
                                <li class="list-inline-item">
                                    <div class="menubar">
                                        <a class="menu-hamburger" href="javascript:void();">
                                            <img src="{{ asset('assets/images/svg-icon/collapse.svg') }}" class="img-fluid menu-hamburger-collapse" alt="collapse">
                                            <img src="{{ asset('assets/images/svg-icon/close.svg') }}" class="img-fluid menu-hamburger-close" alt="close">

                                        </a>
                                    </div>
                                </li>
                                <li class="list-inline-item">

                                </li>
                            </ul>
                        </div>

                    </div>
                    <!-- End col -->
                </div>
                <!-- End row -->
            </div>
            <!-- End Topbar -->
            <!-- Start Breadcrumbbar -->
            <!-- <div class="breadcrumbbar" style="background-color:#FFF5F7;">

            </div> -->
            <div class="row mb-5">

            </div>

            <div class="contentbar">
                <!-- Start row -->