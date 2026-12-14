@extends('backend.layouts.master')

@section('title','Chi tiết liên hệ')

@section('content')

<div class="row">

    <div class="col-lg-8">

        <div class="card">

            <div class="card-header">
                <h3 class="card-title">
                    Chi tiết liên hệ
                </h3>
            </div>

            <div class="card-body">

                <table class="table table-bordered">

                    <tr>
                        <th width="200">Họ tên</th>
                        <td>{{ $contact->name }}</td>
                    </tr>

                    <tr>
                        <th>Email</th>
                        <td>{{ $contact->email }}</td>
                    </tr>

                    <tr>
                        <th>Tiêu đề</th>
                        <td>{{ $contact->subject }}</td>
                    </tr>

                    <tr>
                        <th>Nội dung</th>
                        <td style="white-space: pre-line">
                            {{ $contact->message }}
                        </td>
                    </tr>

                    <tr>
                        <th>Ngày gửi</th>
                        <td>
                            {{ $contact->created_at->format('d/m/Y H:i:s') }}
                        </td>
                    </tr>

                    <tr>
                        <th>Trạng thái</th>
                        <td>

                            @if($contact->is_read)

                                <span class="badge bg-success">
                                    Đã đọc
                                </span>

                            @else

                                <span class="badge bg-danger">
                                    Chưa đọc
                                </span>

                            @endif

                        </td>
                    </tr>

                </table>

            </div>

            <div class="card-footer">

                <a href="{{ route('admin.contact.index') }}"
                    class="btn btn-secondary">

                    Quay lại

                </a>

            </div>

        </div>

    </div>

</div>

@endsection