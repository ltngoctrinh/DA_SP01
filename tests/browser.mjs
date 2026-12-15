import {test,expect} from '@playwright/test';
const pass='Browser123!';
const stamp=Date.now();
async function sign(page,email,password=pass,register=false){
  await page.goto('/');
  await page.getByLabel('Email',{exact:true}).fill(email);
  await page.getByLabel('Mật khẩu',{exact:true}).fill(password);
  if(register){await page.getByRole('button',{name:'Đăng ký',exact:true}).click();await expect(page.locator('#notice')).toHaveText('Đã đăng ký.');}
  await page.getByRole('button',{name:'Đăng nhập',exact:true}).click();
  await expect(page.locator('#logout')).toBeVisible();
}
const buyer=(page,n)=>sign(page,'ui'+stamp+n+'@example.test',pass,true);
async function add(page,index=0,quantity=1){
  const card=page.locator('#catalog article').nth(index);
  await card.locator('input').fill(String(quantity));
  await card.getByRole('button',{name:'Cập nhật giỏ'}).click();
  await expect(page.locator('#cart')).toContainText('× '+quantity);
}
test('UI-01 Đăng ký và đăng nhập',async({page})=>{await buyer(page,1);await expect(page.locator('#shopping')).toBeVisible()});
test('UI-02 Sai mật khẩu',async({page})=>{await page.goto('/');await page.getByLabel('Email',{exact:true}).fill('wrong@example.test');await page.getByLabel('Mật khẩu',{exact:true}).fill(pass);await page.getByText('Đăng nhập',{exact:true}).click();await expect(page.locator('#notice')).toContainText('chưa đúng')});
test('UI-03 Kết hợp bộ lọc',async({page})=>{await page.goto('/');await page.locator('#filter').selectOption('Màn hình');await page.getByLabel('Tìm sản phẩm').fill('24');await page.getByText('Tìm kiếm',{exact:true}).click();await expect(page.locator('article')).toHaveCount(1);await page.getByLabel('Tìm sản phẩm').fill('unknown');await page.getByText('Tìm kiếm',{exact:true}).click();await expect(page.locator('#catalog')).toContainText('Không tìm thấy')});
test('UI-04 Cập nhật và xóa mặt hàng',async({page})=>{await buyer(page,4);await add(page);await add(page,0,2);const card=page.locator('article').first();await card.locator('input').fill('0');await card.getByRole('button').click();await expect(page.locator('#checkout')).toBeDisabled()});
test('UI-05 Đơn hàng có hai sản phẩm',async({page})=>{await buyer(page,5);await add(page);await add(page,1);await page.locator('#checkout').click();await expect(page.locator('#orders')).toContainText('Mới tạo');await expect(page.locator('#checkout')).toBeDisabled()});
test('UI-06 Nhân viên cập nhật trạng thái',async({page})=>{await buyer(page,6);await add(page);await page.locator('#checkout').click();await expect(page.locator('#orders')).toContainText('Mới tạo');await page.locator('#logout').click();await expect(page.locator('#auth')).toBeVisible();await sign(page,'staff@demo.test',process.env.STAFF_PASSWORD);const order=page.locator('#orders p').first();await order.getByText('Đã xác nhận',{exact:true}).click();await expect(order).toContainText('Hoàn tất');await page.reload();await expect(page.locator('#orders p').first()).toContainText('Đã xác nhận')});
test('UI-07 Quyền truy cập của khách hàng',async({page})=>{await buyer(page,7);await page.goto('/#management');await expect(page.locator('#management')).toBeHidden()});
test('UI-08 Giỏ hàng trên thiết bị di động',async({page})=>{await page.setViewportSize({width:375,height:812});await buyer(page,8);await add(page);expect(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth)).toBeTruthy()});
