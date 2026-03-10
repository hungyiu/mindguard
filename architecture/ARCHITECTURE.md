# 系統架構總覽 (使用 Supabase)

摘要：將資料庫與驗證遷移或整合到 Supabase，保留必要的 PHP 後端作為中介或逐步轉換。

主要元件：
- Android App (`MindBuddy`)
- Web Dashboard / PHP (`mindguard`)
- PHP Backend API（現有 `api/`）
- Supabase（Auth、Postgres、Storage、Edge Functions、Realtime）

建議資料表（Postgres）範例：
- users (id, email, role: parent/therapist/admin, supabase_user_id, created_at)
- children (id, name, parent_id, dob, created_at)
- moods (id, child_id, mood_value, note, timestamp)
- audio_files (id, child_id, url, storage_path, uploaded_by, created_at)
- appointments (id, child_id, therapist_id, start_time, end_time, notes)
- conversations (id, from_user, to_user, message, created_at)

Supabase 使用建議：
- Auth：作為中心化登入，支援 Email / Magic Link / OAuth
- Storage：將音訊與檔案存放於 Supabase Storage，或繼續使用 PHP 上傳並儲存 URL
- Server-side：PHP 後端可使用 Supabase 的服務金鑰連接 Postgres（建議放在安全環境變數）
- Edge Functions：用於處理上傳後的轉檔或通知（例如音訊處理、觸發郵件）

遷移步驟（高階）：
1. 在 Supabase 建立專案，設定 Auth 與 Storage
2. 設計並建立資料表（使用 schema migration）
3. 修改 PHP 後端部分 API，使其連接 Supabase Postgres（或使用 Supabase REST）
4. 將前端（Android / Web）逐步切換到 Supabase SDK 或透過經過認證的後端呼叫
5. 測試驗證流程、資料一致性與檔案上傳

安全性與金鑰管理：
- 將 Supabase 的 `service_role` 與 `anon` 金鑰分開管理
- 僅在後端使用 `service_role`，前端使用 `anon` 並搭配 RLS（Row Level Security）

下一步建議：
- 若需要，我可以為關鍵資料表繪製 ERD（實體關係圖）
- 或產生具體的 migration SQL 與 PHP 範例程式碼

