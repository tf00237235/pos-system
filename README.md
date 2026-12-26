# POS System

一套以 Laravel 13 + Filament 5 打造的完整零售 POS（銷售點）系統，包含後台管理介面與獨立的收銀台操作畫面，涵蓋商品、庫存、採購、會員、銷售、班次結算與權限控管等常見零售業功能。

## 功能特色

### 收銀台（`/pos`）

- 班次管理：開班（輸入備用金）／結班（自動計算預期現金與實際點值金額的差異）
- 商品搜尋、分類篩選、條碼／貨號掃描（輸入後按 Enter 快速加入購物車）
- 購物車：數量增減、單項移除、整單清空
- 折扣：支援固定金額或百分比折扣
- 稅金：依商品稅別自動計算內含稅／外加稅
- 會員選擇與紅利點數累積
- 保留訂單（Hold）／恢復訂單（Resume），結帳到一半可暫存給下一位顧客使用
- 多元付款方式（現金、信用卡、電子錢包、銀行轉帳、儲值金），支援單筆訂單拆分多種付款方式
- 結帳完成自動開啟可列印的收據頁面（80mm 出單機樣式）

### 後台管理（`/admin`，Filament）

- **主控台**：今日營業額／毛利、近 7 日營業額趨勢圖、熱銷商品排行
- **商品管理**：商品、商品分類（含快速建立分類）、庫存調整紀錄
- **採購管理**：採購單（動態明細加總）、供應商，確認進貨後自動加庫存
- **會員管理**：會員資料、紅利點數、儲值餘額
- **銷售管理**：銷售訂單查詢、明細與付款紀錄檢視、作廢銷售（自動退回庫存）
- **收銀班次**：各班次開班／結班金額與現金差異歷史記錄
- **報表**：庫存報表（庫存成本總值／零售總值、低庫存清單）
- **系統設定**：商店名稱、電話、地址、幣別符號、收據頁尾文字
- **角色權限**：以 Spatie Permission 為基礎的角色與權限管理（Admin／Manager／Cashier）

## 技術棧

| 項目 | 說明 |
|---|---|
| 後端框架 | Laravel ^13.17 (PHP ^8.3) |
| 後台管理 | Filament ^5.12 |
| 互動元件 | Livewire（收銀台採用傳統 class-based 元件） |
| 權限控管 | spatie/laravel-permission ^8.6 |
| 資料庫 | SQLite（可依需求改為 MySQL／PostgreSQL） |
| 前端樣式 | Tailwind CSS（收銀台透過 CDN 載入） |
| 語系 | 預設 zh_TW（繁體中文） |

## 安裝與啟動

```powershell
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

啟動後開啟瀏覽器：

- 後台管理：`http://127.0.0.1:8000/admin`
- 收銀台：`http://127.0.0.1:8000/pos`

## 測試帳號

資料庫 seed 會建立以下三組帳號（密碼皆為 `password`）：

| 帳號 | 角色 | 權限範圍 |
|---|---|---|
| admin@pos.test | Admin | 完整權限（所有管理功能） |
| manager@pos.test | Manager | 商品／採購／會員／報表／收銀，不含使用者與系統設定 |
| cashier@pos.test | Cashier | 僅收銀台、班次管理、會員查詢 |

## 資料結構概覽

商品（`products`）、分類（`categories`）、稅別（`taxes`）、供應商（`suppliers`）、會員（`customers`）、庫存異動（`stock_movements`）、採購單與明細（`purchase_orders` / `purchase_order_items`）、班次（`registers`）、銷售單與明細（`sales` / `sale_items`）、付款紀錄（`payments`）、系統設定（`settings`），並透過 Spatie Permission 套件管理角色與權限。

## 授權

本專案以 [MIT License](https://opensource.org/licenses/MIT) 授權，基於 Laravel 框架開發。
