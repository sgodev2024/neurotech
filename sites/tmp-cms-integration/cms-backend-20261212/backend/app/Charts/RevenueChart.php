<?php

namespace App\Charts;

use App\Models\SgoOrder;
use ConsoleTVs\Charts\Classes\Chartjs\Chart;
use Illuminate\Support\Facades\DB;

class RevenueChart extends Chart
{
    /**
     * Initializes the chart.
     *
     * @return void
     */
    public function __construct($year)
    {
        parent::__construct();

        $this->title('Doanh thu tháng, năm ' . $year);
        $this->labels(['Tháng 1', 'Tháng 2', 'Tháng 3', 'Tháng 4', 'Tháng 5', 'Tháng 6', 'Tháng 7', 'Tháng 8', 'Tháng 9', 'Tháng 10', 'Tháng 11', 'Tháng 12']);
    }

    public function loadData($year)
    {
        $orders = SgoOrder::whereYear('created_at', $year)->where('status', 'completed')->get(['created_at','total_price']);
        $data = array_fill(0, 12, 0);
        foreach ($orders as $order) { $data[$order->created_at->month - 1] += (float)$order->total_price; }
        $this->dataset('Doanh thu đơn hoàn thành', 'line', $data)->color('rgba(75,192,192,1)')->backgroundColor('rgba(75,192,192,.2)');
    }

    public function loadTotalRevenue($year)
    {
        // Tính tổng doanh thu trong năm
        $totalRevenue = SgoOrder::whereYear('created_at', $year)
            ->where('status', 'completed') // Chỉ tính các đơn hàng đã hoàn thành
            ->sum('total_price'); // Tổng giá trị đơn hàng

        // Trả về tổng doanh thu để bạn có thể hiển thị con số đó
        return $totalRevenue;
    }

    public function loadTopSellingProducts($year)
    {
        // Lấy top 10 sản phẩm bán chạy nhất trong năm
        $topProducts = SgoOrder::join('order_product as op', 'sgo_orders.id', '=', 'op.order_id')
            ->join('sgo_products as sp', 'op.product_id', '=', 'sp.id')
            ->whereYear('sgo_orders.created_at', $year)
            ->where('sgo_orders.status', 'completed')
            ->select(
                'sp.name as product_name', // Tên sản phẩm
                DB::raw('SUM(op.p_qty) as total_quantity') // Tổng số lượng bán
            )
            ->groupBy('sp.name')
            ->orderByDesc(DB::raw('SUM(op.p_qty)'))
            ->limit(10)
            ->get();

        // Lấy tên sản phẩm và số lượng bán để tạo dữ liệu cho biểu đồ
        $productNames = $topProducts->pluck('product_name');
        $productQuantities = $topProducts->pluck('total_quantity');

        // Trả về dữ liệu cho biểu đồ tròn
        return [
            'labels' => $productNames,
            'data' => $productQuantities
        ];
    }

}
