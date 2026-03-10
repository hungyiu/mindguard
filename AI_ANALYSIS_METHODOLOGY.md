# AI 架構分析方法論

## 📚 我如何分析你的系統架構

### 🎯 分析步驟 (Step by Step)

---

## 第一步: 獲取整體結構

### 1.1 查看目錄結構
```
工具: view (type=directory)
目的: 了解項目的文件夾組織

我做了什麼:
- view(".", type="directory") 
  → 看到根目錄有 api/, dashboard/, includes/, config/ 等

結果:
- 發現有 API 層、Dashboard 層、核心功能層
- 發現有 .html 和 .php 混用
```

### 1.2 列出所有 PHP 文件
```
工具: launch-process (PowerShell)
命令: Get-ChildItem -Filter "*.php" -Recurse

我做了什麼:
- 列出所有 PHP 文件的完整路徑
- 統計文件數量和分布

結果:
- 總共 32 個 PHP 文件
- api/ 有 6 個
- dashboard/ 有 3 個
- includes/ 有 9 個
```

---

## 第二步: 理解代碼關係

### 2.1 使用 Codebase Retrieval (語義搜索)
```
工具: codebase-retrieval
這是什麼: Augment 的專有技術,可以用自然語言搜索代碼

我做了什麼:
codebase-retrieval("整個專案的架構概覽,包括所有PHP文件的功能和用途")
codebase-retrieval("所有API端點的PHP文件,包括auth、mood、audio等模組")

它如何工作:
1. 我用自然語言描述我要找什麼
2. AI 引擎分析整個代碼庫
3. 返回最相關的代碼片段

結果:
- 找到 ARCHITECTURE_GUIDE.md (你之前的架構文檔)
- 找到 login_new.php 的實現
- 找到 SessionManager 的定義
- 找到所有 API 端點的代碼
```

### 2.2 查看關鍵文件內容
```
工具: view (查看文件)

我做了什麼:
- view("login.php") → 看到舊版登入
- view("login_new.php") → 看到新版登入
- view("includes/auth.php") → 看到舊版認證函數
- view("includes/session.php") → 看到 SessionManager 類別
- view("api/auth/child_login.php") → 看到 Android API

目的:
- 理解每個文件的功能
- 找出重複的功能
- 識別依賴關係
```

### 2.3 搜索依賴關係
```
工具: codebase-retrieval

我做了什麼:
codebase-retrieval("哪些文件引用或使用了 login.php 或 includes/auth.php")

結果:
- 發現 login.php 只被 login.html 使用
- 發現 auth.php 只被 login.php 使用
- 確認這些文件可以安全刪除
```

---

## 第三步: 分析和分類

### 3.1 功能分類
```
我的思考過程:

1. 按目錄分類:
   - api/ → Android API
   - dashboard/ → Web 界面
   - includes/ → 核心功能
   - config/ → 配置

2. 按用途分類:
   - Web 認證: login_new.php, SessionManager
   - API 認證: api/auth/, auth_helper.php
   - 數據處理: api/mood/, api/audio/
   - 界面組件: components/

3. 識別重複:
   - login.php vs login_new.php
   - auth.php vs SessionManager
   - .html vs .php
```

### 3.2 評分標準
```
我如何評分:

API層 (9/10):
✅ 按功能分類清晰 (auth, mood, audio)
✅ 統一的錯誤處理
✅ 統一的認證機制
⚠️ 缺少一些端點文檔

Dashboard層 (3/10):
✅ Parent 已完成
❌ Therapist 未完成
❌ Admin 未完成
→ 只完成 1/3 = 33% = 3/10

核心功能 (8/10):
✅ 職責分離清晰
✅ 可重用性高
⚠️ 有重複文件 (auth.php)
```

---

## 第四步: 創建視覺化

### 4.1 Mermaid 圖表
```
工具: render-mermaid

我做了什麼:
1. 系統架構圖 - 展示所有層級的關係
2. 問題分析圖 - 展示重複和缺失的文件
3. 行動計劃圖 - 展示改進步驟
4. 評分對比圖 - 展示各模組的評分

Mermaid 語法:
graph TB
    A[前端] --> B[後端]
    B --> C[資料庫]
    
style A fill:#99ff99  # 綠色 = 好
style B fill:#ff9999  # 紅色 = 需改進
```

### 4.2 為什麼用圖表?
```
優點:
✅ 視覺化更容易理解
✅ 一眼看出問題所在
✅ 清楚展示改進路徑
✅ 可以分享給團隊
```

---

## 第五步: 生成報告

### 5.1 創建文檔
```
工具: save-file

我創建了:
1. ARCHITECTURE_ANALYSIS.md - 詳細分析報告
2. QUICK_SUMMARY.md - 快速總結
3. FILE_DELETION_SAFETY_GUIDE.md - 刪除指南
4. AI_ANALYSIS_METHODOLOGY.md - 這份文檔

結構:
- 問題描述
- 詳細分析
- 評分
- 建議
- 行動計劃
```

---

## 🛠️ 我使用的工具 (Tools)

### 1. **view** - 查看文件/目錄
```
用途: 讀取文件內容或列出目錄
範例:
- view(".", type="directory") → 列出目錄
- view("login.php") → 查看文件內容
- view("login.php", view_range=[1, 50]) → 只看前50行
```

### 2. **codebase-retrieval** - 語義搜索
```
用途: 用自然語言搜索代碼
這是 Augment 的核心技術!

範例:
- "找出所有 API 端點"
- "哪些文件使用了 SessionManager"
- "登入功能的實現"

優點:
✅ 不需要知道確切的文件名
✅ 可以搜索概念和功能
✅ 自動找到相關代碼
```

### 3. **launch-process** - 執行命令
```
用途: 執行 shell 命令
範例:
- PowerShell: Get-ChildItem -Filter "*.php"
- Bash: find . -name "*.php"
- grep: grep -r "login.php" .
```

### 4. **render-mermaid** - 生成圖表
```
用途: 創建流程圖、架構圖
語法: Mermaid (類似 Markdown)

範例:
graph LR
    A[開始] --> B[分析]
    B --> C[報告]
```

### 5. **save-file** - 創建文檔
```
用途: 保存分析結果
格式: Markdown (.md)
```

---

## 🎓 通用分析技能 (給其他 AI 的指南)

### 技能 1: 系統架構分析

```markdown
步驟:
1. 列出所有目錄和文件
   - 使用 view(type="directory")
   - 使用 launch-process 列出所有文件

2. 識別架構模式
   - MVC? 分層架構? 微服務?
   - 目錄命名規則
   - 文件組織方式

3. 分析每一層
   - 前端層: HTML/CSS/JS
   - 業務邏輯層: PHP/Python/Java
   - 數據層: Database/API
   - 配置層: Config files

4. 找出問題
   - 重複代碼
   - 缺失功能
   - 不一致的命名
   - 過時的文件
```

### 技能 2: 依賴關係分析

```markdown
步驟:
1. 查看 import/require 語句
   - PHP: require_once, include
   - JavaScript: import, require
   - Python: import, from

2. 搜索函數調用
   - 使用 codebase-retrieval
   - 搜索 "使用了 XXX 函數的文件"

3. 繪製依賴圖
   - A → B (A 依賴 B)
   - 找出循環依賴
   - 找出孤立文件
```

### 技能 3: 代碼質量評估

```markdown
評分維度:
1. 模組化 (Modularity)
   - 單一職責原則
   - 高內聚低耦合
   - 可重用性

2. 可維護性 (Maintainability)
   - 代碼清晰度
   - 註釋完整性
   - 命名規範

3. 完整性 (Completeness)
   - 功能是否完整
   - 是否有缺失
   - 是否有 TODO

4. 一致性 (Consistency)
   - 命名風格
   - 文件結構
   - 錯誤處理
```

### 技能 4: 視覺化呈現

```markdown
圖表類型:
1. 架構圖 (Architecture Diagram)
   - 展示系統層級
   - 展示組件關係

2. 流程圖 (Flow Chart)
   - 展示處理流程
   - 展示決策邏輯

3. 依賴圖 (Dependency Graph)
   - 展示文件依賴
   - 展示模組關係

4. 甘特圖 (Gantt Chart)
   - 展示時間規劃
   - 展示任務優先級
```

---

## 📝 給其他 AI 的完整 Prompt

```
你是一個系統架構分析專家。請分析這個項目的架構:

步驟 1: 探索結構
- 使用 view(".", type="directory") 查看目錄結構
- 使用 launch-process 列出所有源代碼文件
- 記錄文件數量和分布

步驟 2: 理解代碼
- 使用 codebase-retrieval 搜索關鍵功能
- 使用 view 查看重要文件
- 識別架構模式 (MVC, 分層, 微服務等)

步驟 3: 分析問題
- 找出重複代碼
- 找出缺失功能
- 找出不一致的地方
- 評估代碼質量

步驟 4: 視覺化
- 使用 render-mermaid 創建架構圖
- 創建問題分析圖
- 創建改進計劃圖

步驟 5: 生成報告
- 使用 save-file 創建詳細報告
- 包含: 現狀、問題、評分、建議、行動計劃
- 使用 Markdown 格式

評分標準:
- 模組化: 1-10分
- 可維護性: 1-10分
- 完整性: 1-10分
- 一致性: 1-10分
- 整體: 平均分

輸出:
1. ARCHITECTURE_ANALYSIS.md (詳細報告)
2. QUICK_SUMMARY.md (快速總結)
3. 3-4 個 Mermaid 圖表
4. 具體的行動建議
```

---

## ✅ 總結

我的分析方法:
1. ✅ 系統化探索 (目錄 → 文件 → 代碼)
2. ✅ 語義搜索 (codebase-retrieval)
3. ✅ 依賴分析 (誰用了誰)
4. ✅ 質量評估 (評分)
5. ✅ 視覺化呈現 (Mermaid 圖表)
6. ✅ 文檔化輸出 (Markdown 報告)

關鍵技能:
- 不是看了 "skill",而是使用了 Augment 提供的工具
- codebase-retrieval 是核心 (語義搜索代碼)
- Mermaid 用於視覺化
- 系統化的分析方法論

---

## 🎨 Mermaid 圖表製作指南

### 基本語法

#### 1. 流程圖 (Flowchart)
```mermaid
graph TD
    A[開始] --> B{判斷}
    B -->|是| C[執行A]
    B -->|否| D[執行B]
    C --> E[結束]
    D --> E
```

#### 2. 架構圖 (Architecture)
```mermaid
graph LR
    subgraph "前端"
        A[HTML]
        B[CSS]
    end

    subgraph "後端"
        C[PHP]
        D[Database]
    end

    A --> C
    C --> D
```

#### 3. 顏色和樣式
```mermaid
graph LR
    A[正常]
    B[成功]
    C[警告]
    D[錯誤]

    style A fill:#cccccc
    style B fill:#00cc66
    style C fill:#ffcc00
    style D fill:#ff6666
```

### 我使用的顏色方案

```
✅ 綠色 (#00cc66, #99ff99) - 完成、正確、優秀
⚠️ 黃色 (#ffcc00, #ffff99) - 警告、需注意、進行中
❌ 紅色 (#ff6666, #ff9999) - 錯誤、需刪除、問題
🔵 藍色 (#6699ff, #99ccff) - 信息、中性、配置
🟣 紫色 (#cc99ff) - 未來計劃、長期目標
🟠 橙色 (#ffcc99) - 缺失、待完成
```

### 圖表設計原則

```
1. 簡潔明了
   - 不要放太多信息在一個節點
   - 使用簡短的標籤
   - 適當使用換行 (<br/>)

2. 邏輯清晰
   - 從上到下或從左到右
   - 相關的組件放在一起 (subgraph)
   - 使用箭頭表示依賴關係

3. 視覺層次
   - 重要的用亮色
   - 次要的用灰色
   - 問題用紅色
   - 成功用綠色

4. 一致性
   - 同類型的節點用相同顏色
   - 同級別的節點用相同形狀
   - 保持風格統一
```

---

## 🔧 實際案例: 我如何分析你的項目

### 案例 1: 發現重複文件

```
步驟:
1. view("login.php")
   → 看到使用 includes/auth.php
   → 看到使用 $_SESSION['userid']

2. view("login_new.php")
   → 看到使用 SessionManager
   → 看到使用 $_SESSION['user_id']

3. 對比:
   - 兩者都是登入功能
   - 使用不同的 session 變量名
   - login_new.php 更完整 (支持4個角色)

4. 結論:
   - login.php 是舊版
   - 可以安全刪除
```

### 案例 2: 區分 Web vs API

```
觀察:
1. 文件位置
   - api/ 目錄下 → API
   - dashboard/ 目錄下 → Web

2. 輸出格式
   - 有 <!DOCTYPE html> → Web
   - 有 json_encode() → API

3. 認證方式
   - SessionManager::requireLogin() → Web
   - getBearerToken() → API

4. 依賴的 helper
   - includes/session.php → Web
   - includes/auth_helper.php → API
```

### 案例 3: 評估完整性

```
檢查 dashboard/ 目錄:
- parent/ 有 2 個文件 ✅
- therapist/ 是空目錄 ❌
- admin/ 是空目錄 ❌

計算:
- 應該有 3 個角色的 dashboard
- 只完成了 1 個
- 完整性 = 1/3 = 33% = 3/10 分
```

---

## 📚 給其他 AI 的詳細工作流程

### 工作流程模板

```markdown
# 項目架構分析工作流程

## Phase 1: 初步探索 (15分鐘)

### 1.1 查看項目結構
- [ ] view(".", type="directory")
- [ ] 記錄主要目錄: api/, dashboard/, includes/, config/
- [ ] 識別技術棧: PHP, HTML, JavaScript

### 1.2 統計文件
- [ ] launch-process("Get-ChildItem -Filter '*.php' -Recurse")
- [ ] 統計 PHP 文件數量
- [ ] 統計 HTML 文件數量
- [ ] 統計 JS/CSS 文件數量

### 1.3 查找文檔
- [ ] codebase-retrieval("README 或架構文檔")
- [ ] 查看是否有現有的架構說明
- [ ] 了解項目背景和目標

---

## Phase 2: 深入分析 (30分鐘)

### 2.1 分析入口點
- [ ] 找出主要入口文件 (index.php, login.php)
- [ ] view 每個入口文件
- [ ] 理解用戶流程

### 2.2 分析核心功能
- [ ] codebase-retrieval("認證和授權功能")
- [ ] codebase-retrieval("數據庫操作")
- [ ] codebase-retrieval("API 端點")
- [ ] view 關鍵的 helper 文件

### 2.3 分析依賴關係
- [ ] 查看 require/include 語句
- [ ] 繪製依賴圖
- [ ] 找出循環依賴

### 2.4 識別問題
- [ ] 重複代碼
- [ ] 缺失功能
- [ ] 不一致的命名
- [ ] 過時的文件

---

## Phase 3: 評估和評分 (20分鐘)

### 3.1 模組化評分
- [ ] 檢查單一職責原則
- [ ] 檢查代碼重用性
- [ ] 評分 1-10

### 3.2 完整性評分
- [ ] 列出應有的功能
- [ ] 檢查實際完成的功能
- [ ] 計算完成百分比

### 3.3 一致性評分
- [ ] 檢查命名規範
- [ ] 檢查文件結構
- [ ] 檢查錯誤處理

### 3.4 可維護性評分
- [ ] 檢查註釋
- [ ] 檢查文檔
- [ ] 檢查代碼清晰度

---

## Phase 4: 視覺化 (15分鐘)

### 4.1 創建架構圖
- [ ] render-mermaid: 系統架構圖
- [ ] 展示所有層級和組件

### 4.2 創建問題圖
- [ ] render-mermaid: 問題分析圖
- [ ] 標記重複和缺失的文件

### 4.3 創建計劃圖
- [ ] render-mermaid: 改進計劃圖
- [ ] 展示優先級和步驟

---

## Phase 5: 報告生成 (20分鐘)

### 5.1 詳細報告
- [ ] save-file: ARCHITECTURE_ANALYSIS.md
- [ ] 包含: 現狀、問題、評分、建議

### 5.2 快速總結
- [ ] save-file: QUICK_SUMMARY.md
- [ ] 包含: 核心問題、行動計劃

### 5.3 專項指南
- [ ] save-file: 針對性的指南文檔
- [ ] 例如: 刪除指南、重構指南

---

## Phase 6: 驗證和交付 (10分鐘)

### 6.1 檢查報告
- [ ] 確保所有圖表正確渲染
- [ ] 確保建議具體可行
- [ ] 確保評分有依據

### 6.2 準備交付
- [ ] 列出所有生成的文件
- [ ] 總結關鍵發現
- [ ] 提供下一步建議
```

---

## 🎯 關鍵成功因素

### 1. 系統化思維
```
不要:
❌ 隨機查看文件
❌ 只看表面問題
❌ 主觀評價

要:
✅ 按步驟分析
✅ 深入理解依賴
✅ 客觀評分
```

### 2. 使用正確的工具
```
查看文件 → view
搜索代碼 → codebase-retrieval
執行命令 → launch-process
創建圖表 → render-mermaid
保存報告 → save-file
```

### 3. 清晰的溝通
```
使用:
✅ 視覺化圖表
✅ 具體的例子
✅ 明確的評分
✅ 可行的建議
✅ 優先級排序
```

### 4. 實用的建議
```
不要:
❌ "代碼需要改進" (太籠統)
❌ "建議重構" (沒有具體步驟)

要:
✅ "刪除 login.php,使用 login_new.php"
✅ "創建 dashboard/therapist/index.php"
✅ "合併 auth.php 到 SessionManager"
```

---

## 📖 學習資源

### Mermaid 語法
- 官方文檔: https://mermaid.js.org/
- 在線編輯器: https://mermaid.live/

### 架構分析
- 分層架構 (Layered Architecture)
- MVC 模式 (Model-View-Controller)
- 微服務架構 (Microservices)
- RESTful API 設計

### 代碼質量
- SOLID 原則
- DRY (Don't Repeat Yourself)
- KISS (Keep It Simple, Stupid)
- 單一職責原則

---

## ✅ 檢查清單

在完成分析前,確保:

- [ ] 查看了所有主要目錄
- [ ] 理解了項目的架構模式
- [ ] 識別了所有重複代碼
- [ ] 找出了所有缺失功能
- [ ] 給出了具體的評分和依據
- [ ] 創建了至少 3 個視覺化圖表
- [ ] 生成了詳細的分析報告
- [ ] 提供了可執行的行動計劃
- [ ] 建議有優先級排序
- [ ] 所有建議都是具體可行的

