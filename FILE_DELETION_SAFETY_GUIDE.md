# 文件刪除安全指南

## ⚠️ 關於「過時的PHP」的詳細說明

### 什麼是「過時」?

**過時 = 功能已被新版本取代,不再被使用**

---

## 🔍 詳細分析

### 1️⃣ login.php (舊版登入)

#### 功能:
- 舊版的登入頁面
- 使用舊的 session 方式 (`$_SESSION['userid']`)
- 只支持 `doctor` 和 `parent` 兩個角色

#### 依賴關係:
```php
login.php 依賴:
├── includes/session_config.php  (舊版session配置)
├── includes/auth.php            (舊版認證函數)
└── config/db_config.php         (資料庫配置 - 仍在使用)
```

#### 被誰使用?
- ❌ **沒有任何文件使用它**
- 只有 `login.html` 的表單提交到 `login.php`,但 `login.html` 也是要刪除的

#### 新版替代:
- ✅ `login_new.php` (使用 SessionManager)
- 支持 4 個角色: parent, guardian, therapist, admin
- 更安全的 session 管理

#### 可以刪除嗎?
- ✅ **可以安全刪除**
- 前提: 確保所有用戶都使用 `login_new.php`

---

### 2️⃣ includes/auth.php (舊版認證函數)

#### 功能:
```php
- authenticateUser()   // 用戶認證
- isLoggedIn()        // 檢查登入 (檢查 $_SESSION['userid'])
- requireLogin()      // 要求登入
- hasRole()           // 角色檢查
- requireRole()       // 要求角色
- logout()            // 登出
```

#### 被誰使用?
- ❌ **只被 login.php 使用** (login.php 也要刪除)
- ✅ 新版代碼都使用 `SessionManager` 類別

#### 新版替代:
```php
// 舊版 (auth.php)
isLoggedIn()
requireLogin()
hasRole('parent')

// 新版 (SessionManager in session.php)
SessionManager::isLoggedIn()
SessionManager::requireLogin()
SessionManager::hasRole('parent')
```

#### 可以刪除嗎?
- ✅ **可以安全刪除**
- 所有功能已被 `SessionManager` 取代

---

### 3️⃣ includes/session_config.php (舊版session配置)

#### 功能:
- 直接執行 session 配置
- 設置 cookie 參數
- 處理 session 超時

#### 被誰使用?
- ❌ **只被 login.php 使用** (login.php 也要刪除)

#### 新版替代:
- ✅ `SessionManager::start()` 已包含所有配置

#### 可以刪除嗎?
- ✅ **可以安全刪除**

---

## 📋 刪除前檢查清單

### ⚠️ 在刪除前,請先確認:

```bash
# 1. 檢查是否有其他文件引用 login.php
grep -r "login.php" --include="*.php" --include="*.html" .

# 2. 檢查是否有其他文件引用 auth.php
grep -r "includes/auth.php" --include="*.php" .
grep -r "require.*auth.php" --include="*.php" .

# 3. 檢查是否有其他文件引用 session_config.php
grep -r "session_config.php" --include="*.php" .
```

### 預期結果:
```
login.php:
- login.html (也要刪除)
- 可能有一些舊的 HTML 文件

auth.php:
- login.php (也要刪除)

session_config.php:
- login.php (也要刪除)
```

---

## 🎯 Web vs Android API 的區別

### 🌐 Web 網站文件 (給人類用戶使用)

```
用途: 瀏覽器訪問,有完整的 HTML 界面

文件特徵:
- 有 HTML 輸出 (<!DOCTYPE html>)
- 使用 SessionManager (session.php)
- 包含 header.php 和 sidebar.php
- 在 dashboard/ 目錄下

範例:
✅ login_new.php           # Web 登入頁面
✅ dashboard/parent/index.php   # 家長儀表板
✅ dashboard/parent/children.php # 孩子列表頁面
✅ components/header.php   # 網站頂部導航
✅ components/sidebar.php  # 網站側邊欄

認證方式:
- 使用 PHP Session
- SessionManager::requireLogin()
- Cookie-based
```

### 📱 Android API 文件 (給 App 使用)

```
用途: Android App 調用,返回 JSON 數據

文件特徵:
- 在 api/ 目錄下
- 返回 JSON 格式
- 使用 Bearer Token 認證
- 使用 auth_helper.php
- 使用 response_helper.php

範例:
✅ api/auth/child_login.php      # Android 登入 API
✅ api/mood/save_mood.php        # 保存情緒 API
✅ api/audio/upload_sound.php    # 上傳音訊 API
✅ includes/auth_helper.php      # API Token 驗證
✅ includes/response_helper.php  # JSON 回應格式

認證方式:
- 使用 Bearer Token
- Authorization: Bearer {token}
- Token 存在 session_tokens 表
```

### 📊 對比表

| 項目 | Web 網站 | Android API |
|------|---------|-------------|
| **目錄** | `dashboard/`, 根目錄 | `api/` |
| **輸出** | HTML 頁面 | JSON 數據 |
| **認證** | PHP Session | Bearer Token |
| **用戶** | 家長/治療師/管理員 | 兒童 (通過 App) |
| **Helper** | `session.php` (SessionManager) | `auth_helper.php` |
| **範例** | `dashboard/parent/index.php` | `api/mood/save_mood.php` |

---

## 🗑️ 安全刪除步驟

### 步驟 1: 備份 (可選但建議)

```bash
# 創建備份目錄
mkdir backup_old_files

# 移動文件到備份目錄 (而不是直接刪除)
mv login.php backup_old_files/
mv includes/auth.php backup_old_files/
mv includes/session_config.php backup_old_files/
```

### 步驟 2: 測試網站

```
1. 訪問 login_new.php
2. 測試登入功能
3. 測試 dashboard/parent/
4. 確保一切正常
```

### 步驟 3: 確認無誤後刪除

```bash
# 如果測試 1-2 週都沒問題,可以永久刪除
rm -rf backup_old_files/
```

---

## ❓ 常見問題

### Q1: 刪除後會影響 Android App 嗎?
**答**: ❌ **不會!**
- Android App 使用 `api/` 目錄下的文件
- `login.php` 和 `auth.php` 只用於 Web 網站
- 兩者完全獨立

### Q2: 如果刪除後出問題怎麼辦?
**答**: 
1. 如果有備份,直接恢復
2. 或者使用 Git 恢復: `git checkout login.php`

### Q3: HTML 文件為什麼要刪除?
**答**: 
- HTML 是靜態的,無法處理後端邏輯
- 無法連接資料庫
- 無法做權限檢查
- 已經有對應的 PHP 版本

### Q4: 刪除 admin 相關的建議?
**答**: 
- ✅ 好的!如果不需要 admin 功能,就不用創建
- 只需要創建 parent 和 therapist 的頁面

---

## 📝 最終建議

### 可以安全刪除的文件 (7個):

```bash
# 舊版 PHP (3個)
rm login.php
rm includes/auth.php
rm includes/session_config.php

# 靜態 HTML (4個 - 如果不需要參考)
rm login.html
rm index.html
rm dashboard.html
rm children.html

# 其他 HTML 可以保留作為設計參考
# register.html - 可以參考來做 register.php
# alerts.html - 可以參考來做 alerts.php
# account.html - 可以參考來做 account.php
```

### 需要創建的文件 (只需 6個,不含 admin):

```
✅ register.php                      # 註冊頁面
✅ dashboard/parent/alerts.php       # 警報頁面
✅ dashboard/parent/account.php      # 帳號設定
✅ dashboard/therapist/index.php     # 治療師儀表板
✅ dashboard/therapist/patients.php  # 病患列表
✅ dashboard/therapist/account.php   # 治療師帳號設定
```

---

## ✅ 總結

**「過時」的意思**:
- 功能已被新版本取代
- 不再被其他文件使用
- 刪除後不會影響系統運作

**刪除後果**:
- ✅ 沒有負面影響
- ✅ 代碼更清晰
- ✅ 減少混淆
- ✅ 更容易維護

**建議**:
1. 先移動到備份目錄 (不要直接刪除)
2. 測試 1-2 週
3. 確認無誤後永久刪除

