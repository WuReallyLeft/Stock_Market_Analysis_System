# 股市分析系統

這是一個使用 Laravel 框架和 Docker 建置的簡易股市數據分析 Web 應用程式。系統提供使用者認證、股票數據儀表板、價格查詢，以及趨勢圖表視覺化等功能。

---

## ✨ 功能亮點

- **使用者認證:** 包含註冊、登入、登出功能，並具備基於資料庫的登入失敗次數限制。
- **儀表板:** 整合顯示最近登入活動、股價查詢、產業查詢等多項功能。
- **股價視覺化:** 提供多線折線圖與 K 線圖，視覺化呈現股票的歷史價格數據。
- **數據查詢:** 
    - 依據股票代號與日期查詢詳細價量資訊。
    - 查詢特定產業的所有股票列表。
    - 查詢指定股票在特定日期區間內的最高價。
- **個人化主題:** 
    - 全站採用深色主題，提供舒適的視覺體驗。
    - 客製化的 Logo 與 Favicon，符合股市分析主題。
- **容器化環境:** 使用 Docker 與 Docker Compose 進行容器化，簡化了開發環境的設定與部署流程。

---

## 🛠️ 技術棧

- **後端:** PHP 8.2, Laravel 11
- **前端:** Blade, Tailwind CSS, Chart.js
- **資料庫:** MySQL 8
- **開發環境:** Docker, Docker Compose, Nginx, NPM

---

## 🚀 安裝與使用教學

請遵循以下步驟在您的本機環境中設定並執行此專案。

### 1. 環境要求

請先確保您的電腦已安裝以下軟體：
- [Docker](https://www.docker.com/products/docker-desktop/)
- [Docker Compose](https://docs.docker.com/compose/install/)

### 2. 安裝步驟

**Step 1: 取得專案**

複製此專案至您的本機電腦。

```bash
git clone https://github.com/WuReallyLeft/Stock_Market_Analysis_System.git
cd Stock_Market_Analysis_System
```

**Step 2: 設定環境變數**

專案的環境變數需要手動設定。請先複製 `html/.env.example` 檔案，並將其命名為 `html/.env`。

```bash
# Windows
copy html\.env.example html\.env

# macOS / Linux
cp html/.env.example html/.env
```

接下來，請開啟 `html/.env` 檔案，並**修改以下資料庫連線設定**，使其能連接到 Docker 中的 MySQL 服務：

```env
DB_CONNECTION=mysql
DB_HOST=db
DB_PORT=3306
DB_DATABASE=app
DB_USERNAME=user
DB_PASSWORD=user_password
```

**Step 3: 啟動 Docker 容器**

在專案根目錄下，執行以下指令來建置映像檔並在背景啟動所有服務（包含 Web Server, PHP, MySQL）。

```bash
docker-compose up -d --build
```

**Step 4: 安裝專案依賴套件**

容器啟動後，進入 PHP 容器來安裝 Composer 和 NPM 的依賴套件。

```bash
# 安裝 PHP (後端) 依賴套件
docker-compose exec php composer install

# 安裝 Node.js (前端) 依賴套件
docker-compose exec php npm install
```

**Step 5: 產生應用程式金鑰 (APP_KEY)**

Laravel 需要一組應用程式金鑰來進行加密作業。執行以下指令來產生：

```bash
docker-compose exec php php artisan key:generate
```

**Step 6: 編譯前端資源**

執行以下指令來編譯專案的前端 CSS 與 JavaScript 檔案。

```bash
docker-compose exec php npm run build
```

**Step 7: 執行資料庫遷移**

此指令會根據專案中的遷移檔案，在資料庫中建立所有必要的資料表。

```bash
docker-compose exec php php artisan migrate
```

**Step 8: 匯入股票資料**

本專案包含一個自訂指令，用於從 CSV 檔案匯入初始的股票基本資料與每日價量資訊。

**重要：** 在執行指令前，請確保 `html/storage/app/csv/` 目錄下已有名為 `twse_stock_basic_info.csv` 和 `twse_market_full.csv` 的資料檔案。

```bash
docker-compose exec php php artisan import:stock-data
```

### 3. 開始使用

恭喜！安裝完成後，您可以透過瀏覽器開啟 `http://localhost` 來訪問本應用程式。

- 您可以註冊一個新帳號，或使用已有的帳號登入。
- 登入後，您將被導向至功能豐富的儀表板頁面。
- 如果您想直接存取資料庫，可以使用 phpMyAdmin，網址為 `http://localhost:8081`。

---