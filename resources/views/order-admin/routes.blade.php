@extends('layouts.dashboard', ['headerView' => 'order-admin.components.header', 'menuView' => 'order-admin.components.menu'])

@section('title', 'Order Admin | Add Shop')

@section('content')
    @php
        $currentSort = $sort ?? null;
        $currentDirection = $direction ?? 'asc';

        $sortLink = function ($column) use ($currentSort, $currentDirection) {
            $nextDirection = ($currentSort === $column && $currentDirection === 'asc') ? 'desc' : 'asc';
            return request()->fullUrlWithQuery([
                'sort' => $column,
                'direction' => $nextDirection,
                'page' => null,
            ]);
        };

        $sortIcon = function ($column) use ($currentSort, $currentDirection) {
            if ($currentSort !== $column) {
                return '<span class="text-muted">&#8645;</span>';
            }
            return $currentDirection === 'asc' ? '&#9650;' : '&#9660;';
        };
    @endphp
    <div class="dashboard-wrapper">
        <div class="dashboard-ecommerce">
            <div class="container-fluid dashboard-content ">
                <!-- ============================================================== -->
                <!-- pageheader  -->
                <!-- ============================================================== -->
                <div class="row">
                    <div class="col-xl-12 col-lg-12 col-md-12 col-sm-12 col-12">
                        <div class="page-header">
                            <h2 class="pageheader-title"> Add Routes </h2>
                            <div class="page-breadcrumb">
                                <nav aria-label="breadcrumb">
                                    <ol class="breadcrumb">
                                        <li class="breadcrumb-item"><a href="/order-admin/dashboard" class="breadcrumb-link">Dashboard</a></li>
                                        <li class="breadcrumb-item active" aria-current="page">Add Routes</li>
                                    </ol>
                                </nav>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- ============================================================== -->
                <!-- end pageheader  -->
                <!-- ============================================================== -->
                <div class="ecommerce-widget">

                    <div class="row">
                        <!-- ============================================================== -->

                        <!-- ============================================================== -->

                        <!-- recent orders  -->
                        <!-- ============================================================== -->
                        @if (Auth::user()->role === 'view')
                        <div class="col-12">
                            <div class="card">
                                <h5 class="card-header">All Routs</h5>
                                <form action="/order-admin/routes" method="GET">
                                    @if ($currentSort)
                                    <input type="hidden" name="sort" value="{{ $currentSort }}">
                                    <input type="hidden" name="direction" value="{{ $currentDirection }}">
                                    @endif
                                    <div class="input-group flex-nowrap p-2">
                                        <input type="text" class="form-control" id="ordering_admin_all_items_srch"
                                            placeholder="Search Routes" aria-describedby="addon-wrapping" name="search"
                                            value="{{ request('search') }}">
                                        <button type="submit" class="input-group-text btn" id="addon-wrapping">Search</button>
                                    </div>
                                </form>
                                <div class="card-body p-0">
                                    <div class="table-responsive">
                                        <table class="table">
                                            <thead class="bg-light">
                                                <tr class="border-0">
                                                    <th class="border-0">#</th>
                                                    <th class="border-0">
                                                        <a href="{{ $sortLink('index') }}" class="text-dark" style="text-decoration: none;">Route Index {!! $sortIcon('index') !!}</a>
                                                    </th>
                                                    <th class="border-0">
                                                        <a href="{{ $sortLink('name') }}" class="text-dark" style="text-decoration: none;">Route Name {!! $sortIcon('name') !!}</a>
                                                    </th>
                                                    <th class="border-0">
                                                        <a href="{{ $sortLink('type') }}" class="text-dark" style="text-decoration: none;">Route Type {!! $sortIcon('type') !!}</a>
                                                    </th>
                                                    <th class="border-0">
                                                        <a href="{{ $sortLink('time') }}" class="text-dark" style="text-decoration: none;">Route Time {!! $sortIcon('time') !!}</a>
                                                    </th>
                                                    <th class="border-0">Shops</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($routes as $route)
                                                <tr>
                                                    <td>{{$loop->iteration}}</td>
                                                    <td>{{$route->index}}</td>
                                                    <td>{{$route->name}}</td>
                                                    <td>{{$route->type}}</td>
                                                    <td>{{$route->time}}</td>
                                                    <td>
                                                        @php
                                                        $shops = DB::table('shops')->where('morning_route', $route->name)->orWhere('evening_route',$route->name)->get();
                                                        @endphp
                                                        @foreach($shops as $shop)
                                                        <span>{{ $shop->branch_code .' '. $shop->name }} | </span>
                                                        @endforeach
                                                    </td>
                                                </tr>
                                                @endforeach
                                                <tr>
                                                    <td></td>
                                                    <td colspan="2">{{ $routes->links() }}</td>
                                                    <td></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @else
                        <div class="col-xl-3 col-lg-12 col-md-6 col-sm-12 col-12">
                            <!-- ============================================================== -->
                            <!-- top perfomimg  -->
                            <!-- ============================================================== -->
                            <div class="row">
                                <div class="col-12">
                                    <div class="card">
                                        <h5 class="card-header">Add Route</h5>
                                        <div class="card-body p-0">
                                            <form action="/order-admin/add-route" method="POST" class="p-2">
                                                @csrf
                                                @if ($errors->any())
                                                <div class="alert alert-danger">
                                                    <ul>
                                                        @foreach ($errors->all() as $error)
                                                        <li>{{ $error }}</li>
                                                        @endforeach
                                                    </ul>
                                                </div>
                                                @endif
                                                @if (session('success'))
                                                <div class="alert alert-success">
                                                    {{ session('success') }}
                                                </div>
                                                @endif
                                                @if (session('error'))
                                                <div class="alert alert-danger">
                                                    {{ session('error') }}
                                                </div>
                                                @endif
                                                <div class="form-group">
                                                    <label for="inputText3" class="col-form-label">Route Index</label>
                                                    <input name="index" id="route_index" type="text" class="form-control" placeholder="Route Index" value="{{old('index')}}">
                                                </div>
                                                <div class="form-group">
                                                    <label for="inputEmail">Route Name</label>
                                                    <input name="name" id="route_name" type="text" placeholder="Route Name" class="form-control" value="{{old('name')}}">
                                                </div>
                                                <div class="form-group">
                                                    <label for="input-select">Route Type</label>
                                                    <select class="form-control" id="route_type" name="type">
                                                        <option value="">Select Route Type</option>
                                                        <option value="Normal">Normal</option>
                                                        <option value="Special">Special</option>
                                                        <option value="PBD">PBD</option>
                                                    </select>
                                                </div>
                                                <div class="form-group">
                                                    <label for="input-select">Route Time</label>
                                                    <select class="form-control" name="time">
                                                        <option value="">Select Route Time</option>
                                                        @foreach ($route_times as $route_time)
                                                        <option value="{{ $route_time }}">{{ $route_time }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div>
                                                    <button type="submit" class="btn btn-primary">Add</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                            </div>

                            <!-- ============================================================== -->
                            <!-- end top perfomimg  -->
                            <!-- ============================================================== -->
                        </div>

                        <div class="col-xl-9 col-lg-12 col-md-6 col-sm-12 col-12">
                            <div class="card">
                                <h5 class="card-header">All Routs</h5>
                                <form action="/order-admin/routes" method="GET">
                                    @if ($currentSort)
                                    <input type="hidden" name="sort" value="{{ $currentSort }}">
                                    <input type="hidden" name="direction" value="{{ $currentDirection }}">
                                    @endif
                                    <div class="input-group flex-nowrap p-2">
                                        <input type="text" class="form-control" id="ordering_admin_all_items_srch"
                                            placeholder="Search Routes" aria-describedby="addon-wrapping" name="search"
                                            value="{{ request('search') }}">
                                        <button type="submit" class="input-group-text btn" id="addon-wrapping">Search</button>
                                    </div>
                                </form>
                                <div class="card-body p-0">
                                    <div class="table-responsive">
                                        <table class="table">
                                            <thead class="bg-light">
                                                <tr class="border-0">
                                                    <th class="border-0">#</th>
                                                    <th class="border-0">
                                                        <a href="{{ $sortLink('index') }}" class="text-dark" style="text-decoration: none;">Route Index {!! $sortIcon('index') !!}</a>
                                                    </th>
                                                    <th class="border-0">
                                                        <a href="{{ $sortLink('name') }}" class="text-dark" style="text-decoration: none;">Route Name {!! $sortIcon('name') !!}</a>
                                                    </th>
                                                    <th class="border-0">
                                                        <a href="{{ $sortLink('type') }}" class="text-dark" style="text-decoration: none;">Route Type {!! $sortIcon('type') !!}</a>
                                                    </th>
                                                    <th class="border-0">
                                                        <a href="{{ $sortLink('time') }}" class="text-dark" style="text-decoration: none;">Route Time {!! $sortIcon('time') !!}</a>
                                                    </th>
                                                    <th class="border-0">Shops</th>
                                                    <th class="border-0"></th>
                                                    <th class="border-0"></th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($routes as $route)
                                                <tr>
                                                    <td>{{$loop->iteration}}</td>
                                                    <td>{{$route->index}}</td>
                                                    <td>{{$route->name}}</td>
                                                    <td>{{$route->type}}</td>
                                                    <td>{{$route->time}}</td>
                                                    <td>
                                                        @php
                                                        $shops = DB::table('shops')->where('morning_route', $route->name)->orWhere('evening_route',$route->name)->get();
                                                        @endphp
                                                        @foreach($shops as $shop)
                                                        <span>{{ $shop->branch_code .' '. $shop->name }} | </span>
                                                        @endforeach
                                                    </td>
                                                    <td>
                                                        <!-- Update Button -->
                                                        <button type="button" class="btn btn-outline-primary" data-toggle="modal" data-target="#updateRouteModal{{ $route->id }}">
                                                            Update
                                                        </button>
                                                    </td>
                                                    <form method="POST" action="{{route('order-admin-delete-route', $route->id)}}">
                                                        @csrf
                                                        <td><button type="submit" onclick="return confirmDelete();"
                                                                class="btn btn-outline-danger">Delete</button></td>
                                                    </form>
                                                </tr>
                                                <!-- Update Modal -->
                                                <div class="modal fade" id="updateRouteModal{{ $route->id }}" tabindex="-1" role="dialog" aria-labelledby="updateModalLabel{{ $route->id }}" aria-hidden="true">
                                                    <div class="modal-dialog" role="document">
                                                        <div class="modal-content">
                                                            <form action="{{ route('order-admin-update-route', $route->id) }}" method="POST" enctype="multipart/form-data">
                                                                @csrf
                                                                @method('PUT')
                                                                <div class="modal-header">
                                                                    <h5 class="modal-title" id="updateModalLabel{{ $route->id }}">Update Category</h5>
                                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                                        <span aria-hidden="true">&times;</span>
                                                                    </button>
                                                                </div>
                                                                <div class="modal-body">
                                                                    <div class="form-group">
                                                                        <label for="category">Route Index</label>
                                                                        <input type="text" class="form-control" name="index" value="{{ $route->index }}" required>
                                                                    </div>
                                                                    <div class="form-group">
                                                                        <label for="category">Route Name</label>
                                                                        <input type="text" class="form-control" name="name" value="{{ $route->name }}" required>
                                                                    </div>
                                                                    <div class="form-group">
                                                                        <label for="input-select">Route Type</label>
                                                                        <select class="form-control" id="route_type" name="type">
                                                                            <option value="">Select Route Type</option>
                                                                            <option value="Normal" @selected($route->type === 'Normal')>Normal</option>
                                                                            <option value="Special" @selected($route->type === 'Special')>Special</option>
                                                                            <option value="PBD" @selected($route->type === 'PBD')>PBD</option>
                                                                        </select>
                                                                    </div>
                                                                    <div class="form-group">
                                                                        <label for="input-select">Route Time</label>
                                                                        <select class="form-control" name="time">
                                                                            <option value="">Select Route Time</option>
                                                                            @foreach ($route_times as $route_time)
                                                                            <option value="{{ $route_time }}" @selected($route->time === $route_time)>{{ $route_time }}</option>
                                                                            @endforeach
                                                                        </select>
                                                                    </div>
                                                                </div>
                                                                <div class="modal-footer">
                                                                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Close</button>
                                                                    <button type="submit" class="btn btn-outline-primary">Save changes</button>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                                @endforeach
                                                <tr>
                                                    <td></td>
                                                    <td colspan="4">{{ $routes->links() }}</td>
                                                    <td></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @endif
                        <!-- ============================================================== -->
                        <!-- end recent orders  -->

                    </div>

                </div>
            </div>
        </div>

    </div>
    
@endsection

@push('scripts')
<script>
        function confirmDelete() {
            return confirm('Are you sure you want to delete this item?');
        }
    </script>
@endpush
