<?php

namespace Database\Seeders;

use App\Models\{Brand, Category, Customer, Product, Purchase, PurchaseItem, Supplier, Unit, User};
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class VietnamStoreSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['pcs'=>['Chiếc','chiếc'], 'kg'=>['Kilôgam','kg'], 'L'=>['Lít','l'], 'm'=>['Mét','m'], 'dz'=>['Tá','tá'], 'box'=>['Hộp','hộp']] as $old=>[$title,$symbol]) {
            Unit::where('short_name',$old)->update(['title'=>$title,'short_name'=>$symbol]);
        }
        $unit = Unit::where('short_name','chiếc')->firstOrFail();
        $license = Unit::create(['title'=>'Giấy phép','short_name'=>'GP']);
        $customers = [
            ['Nguyễn Minh Anh','Hà Nội'], ['Trần Đức Huy','Bắc Ninh'],
            ['Lê Thu Hà','Đà Nẵng'], ['Phạm Hải Nam','Hải Phòng'],
            ['Vũ Ngọc Linh','TP. Hồ Chí Minh'], ['Đặng Gia Bảo','Huế'],
            ['Bùi Khánh Vy','Cần Thơ'], ['Đỗ Hoàng Phúc','Hưng Yên'],
            ['Hoàng Mai Chi','Quảng Ninh'], ['Phan Quang Minh','Nghệ An'],
        ];
        foreach ($customers as $i=>[$name,$city]) {
            Customer::create(['name'=>$name,'phone'=>sprintf('090000%04d',$i+1),'address'=>"Địa chỉ mẫu, $city"]);
        }
        $suppliers = [];
        foreach (['Phân phối Tin học Bắc Hà','Thiết bị văn phòng An Việt','Linh kiện Sông Hồng','Giải pháp phần mềm Hướng Việt'] as $i=>$name) {
            $suppliers[] = Supplier::create(['name'=>$name,'phone'=>sprintf('0280000%04d',$i+1),'address'=>'Địa chỉ mẫu, '.['Bắc Ninh','Đà Nẵng','Hà Nội','TP. Hồ Chí Minh'][$i]]);
        }
        $items = [
            // Mã, tên, danh mục, thương hiệu, giá nhập, giá bán, số lượng nhập.
            ['LT01','Máy tính xách tay văn phòng 14 inch','Máy tính','Bắc Hà',8200000,9900000,2],
            ['LT02','Máy tính xách tay học tập 15 inch','Máy tính','Bắc Hà',7100000,8500000,2],
            ['PC01','Máy tính để bàn mini 16 GB','Máy tính','Bắc Hà',5300000,6490000,2],
            ['MH01','Màn hình văn phòng 24 inch','Màn hình','An Việt',2050000,2590000,4],
            ['MH02','Màn hình đồ họa 27 inch','Màn hình','An Việt',3480000,4290000,2],
            ['BP01','Bàn phím cơ có dây','Phụ kiện','An Việt',480000,650000,12],
            ['BP02','Bàn phím không dây nhỏ gọn','Phụ kiện','An Việt',320000,450000,10],
            ['CH01','Chuột quang không dây','Phụ kiện','An Việt',110000,169000,20],
            ['TN01','Tai nghe hội nghị có mic','Phụ kiện','An Việt',240000,350000,8],
            ['WC01','Webcam học trực tuyến Full HD','Phụ kiện','An Việt',390000,550000,4],
            ['OC01','Ổ cứng SSD 1 TB','Linh kiện','Sông Hồng',1190000,1490000,6],
            ['OC02','Ổ cứng SSD 512 GB','Linh kiện','Sông Hồng',650000,890000,7],
            ['RM01','Bộ nhớ RAM DDR4 16 GB','Linh kiện','Sông Hồng',640000,820000,5],
            ['US01','USB lưu trữ 64 GB','Lưu trữ','Sông Hồng',90000,139000,20],
            ['CB01','Cáp HDMI 2 mét','Phụ kiện','Sông Hồng',45000,79000,15],
            ['KT01','Bộ chia USB bốn cổng','Phụ kiện','An Việt',125000,189000,0],
            ['PM01','Phần mềm kế toán một năm','Phần mềm','Hướng Việt',850000,1190000,5],
            ['PM02','Phần mềm quản lý kho một năm','Phần mềm','Hướng Việt',960000,1390000,4],
            ['PM03','Bản quyền bảo vệ máy tính một năm','Phần mềm','Hướng Việt',170000,259000,1],
            ['PM04','Phần mềm sao lưu dữ liệu','Phần mềm','Hướng Việt',420000,599000,0],
        ];
        $groups = [];
        foreach ($items as [$code,$name,$category,$brand,$cost,$price,$qty]) {
            $item = Product::create([
                'name'=>$name,'slug'=>Str::slug($name),'sku'=>'H2-'.$code,
                'description'=>"Sản phẩm mẫu dùng để kiểm thử bán hàng tại Cửa hàng H2 (dùng thử).",
                'category_id'=>Category::firstOrCreate(['name'=>$category])->id,
                'brand_id'=>Brand::firstOrCreate(['name'=>$brand])->id,
                'unit_id'=>($category==='Phần mềm'?$license:$unit)->id,
                'price'=>$price,'purchase_price'=>$cost,'quantity'=>$qty,'status'=>1,
                'discount'=>0,'discount_type'=>'fixed',
            ]);
            if ($qty>0) $groups[$brand][]=$item;
        }
        $user = User::where('email','admin@h2store.test')->firstOrFail();
        foreach (['Bắc Hà','An Việt','Sông Hồng','Hướng Việt'] as $i=>$brand) {
            $lines=$groups[$brand];
            $total=array_sum(array_map(fn($item)=>$item->purchase_price*$item->quantity,$lines));
            $order=Purchase::create(['supplier_id'=>$suppliers[$i]->id,'user_id'=>$user->id,
                'sub_total'=>$total,'grand_total'=>$total,'status'=>1,'date'=>now()->subDays(4-$i)]);
            foreach ($lines as $item) {
                PurchaseItem::create(['purchase_id'=>$order->id,'product_id'=>$item->id,
                    'purchase_price'=>$item->purchase_price,'price'=>$item->price,'quantity'=>$item->quantity]);
            }
        }
    }
}
