# -*- coding: utf-8 -*-
"""
抓取 TWSE 全市場 (不含權證/牛熊證) 2025-07-01 ~ 2025-07-31
輸出：twse_market_202507_full.csv

輸出欄位（英文標準化）:
  stock_code, date, open_price, close_price, high_price, low_price, volume,
  trade_count, amount, price_diff

說明:
- 主要使用: https://www.twse.com.tw/exchangeReport/MI_INDEX?response=csv&type=ALLBUT0999&date=YYYYMMDD
- 若 CSV 找不到會嘗試 JSON 備援。
- 依 TWSE CSV 的實務經驗，會從 CSV 找到包含「證券代號」「收盤價」「開盤價」等的表格段落再解析。 
  (參考教學與官方說明)。:contentReference[oaicite:1]{index=1}
"""

import requests
import pandas as pd
import io
import re
import time
from datetime import datetime, timedelta

# --- 設定區 ---
START = "2025-07-01"
END   = "2025-07-31"
OUTPUT_CSV = "twse_market_full.csv"

BASE_URL = "https://www.twse.com.tw/exchangeReport/MI_INDEX"
HEADERS = {
    "User-Agent": "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36",
    "Referer": "https://www.twse.com.tw/zh/trading/exchange/MI_INDEX.html",
}
# 若想改成指定輸出欄位順序，可調整欄位列表
OUTPUT_COLS = [
    "stock_code", "date", "open_price", "close_price", "high_price", "low_price", "volume",
    "trade_count", "amount", "price_diff"
]

# --- 工具函式 ---
def daterange(start_date, end_date):
    d = start_date
    while d <= end_date:
        yield d
        d += timedelta(days=1)

def fetch_csv_text(date_ymd, timeout=20):
    params = {"response": "csv", "type": "ALLBUT0999", "date": date_ymd}
    resp = requests.get(BASE_URL, params=params, headers=HEADERS, timeout=timeout)
    # 嘗試用伺服器回傳編碼（若亂碼請指定 big5）
    try:
        resp.encoding = resp.apparent_encoding or resp.encoding or "big5"
    except:
        resp.encoding = "big5"
    text = resp.text
    # 如果回傳提示查無資料或內容太短，視為無資料
    if not text or len(text) < 50 or ("查無資料" in text) or ("沒有符合條件" in text) or ("很抱歉" in text):
        return None
    return text

def extract_market_table_from_csv_text(txt):
    """
    從 TWSE 的 csv-like 複合文字中，找出有 '證券代號'、'收盤價' 等欄位的表格段落，
    解析為 pandas.DataFrame（欄位為原始中文欄位）。
    若找不到回傳 None。
    """
    lines = txt.splitlines()
    # 找到 header 的 index（header 行包含 證券代號 與 收盤字樣）
    header_idx = None
    for i, line in enumerate(lines):
        # 去引號比較方便
        check = line.replace('"', '')
        if "證券代號" in check and "收盤" in check:
            header_idx = i
            break
    if header_idx is None:
        return None

    # 從 header_idx 開始往下蒐集表格行，直到遇到空行或備註文字
    data_lines = []
    for line in lines[header_idx:]:
        clean_line = line.strip().replace('"', '')
        if line.strip() == "":
            break
        # 遇到備註說明就結束
        if any(key in clean_line for key in ["備註","漲跌(+/-)欄位符號說明", "當證券代號", "除境外", "本統計資訊"]):
            break
        data_lines.append(line)
    if not data_lines:
        return None

    data_str = "\n".join(data_lines)
    try:
        df = pd.read_csv(io.StringIO(data_str), dtype=str)
    except Exception:
        rows = [r.split(',') for r in data_lines]
        header = [h.strip().replace('"','') for h in rows[0]]
        data = rows[1:]
        df = pd.DataFrame(data, columns=header)
    # 清理欄名空白
    df.columns = [c.strip().replace('\ufeff', '') for c in df.columns]
    return df


def map_and_clean(df_raw, trade_date_iso):
    """
    把 TWSE 原始中文欄位對到我們要的英文欄位並清洗資料。
    回傳標準化 DataFrame，columns = OUTPUT_COLS（若原表缺某些欄位則以 None 填補）。
    """
    # 建立欄位映射（常見中文欄位 -> 需求英文字段）
    # 可能的中文欄位名稱（不同版本 CSV 會有差異），用 regex 檢查
    col_map = {}
    for c in df_raw.columns:
        cc = c.strip()
        if re.search(r'證券代號', cc):
            col_map[c] = "stock_code"
        elif re.search(r'證券名稱|公司簡稱', cc):
            col_map[c] = "stock_name"
        elif re.search(r'開盤', cc):
            col_map[c] = "open_price"
        elif re.search(r'收盤', cc) and not re.search(r'昨', cc):  # 排除 '昨收'
            col_map[c] = "close_price"
        elif re.search(r'最高', cc):
            col_map[c] = "high_price"
        elif re.search(r'最低', cc):
            col_map[c] = "low_price"
        elif re.search(r'成交股數|成交量', cc):
            col_map[c] = "volume"
        elif re.search(r'成交筆數', cc):
            col_map[c] = "trade_count"
        elif re.search(r'成交金額', cc):
            col_map[c] = "amount"
        elif re.search(r'漲跌價差|漲跌價', cc):
            col_map[c] = "price_diff"
    # 建一個空的 result df
    result = pd.DataFrame(columns=OUTPUT_COLS)
    # 若找不到 stock_code 或 close_price 或 volume，仍嘗試，但會記 warning
    if not any(v == "stock_code" for v in col_map.values()):
        # 無證券代號無法繼續
        return None
    # 轉換：逐一建立標準欄位
    for orig_col, mapped in col_map.items():
        # copy 字串並清理千分位逗號與空白
        s = df_raw[orig_col].astype(str).str.replace('"','').str.strip()
        # 移除千分位逗號再嘗試浮點
        if mapped in ("open_price", "close_price", "high_price", "low_price", "price_diff"):
            # 可能包含 '-' 或 '--'
            def to_float_str(x):
                x = str(x).replace(',', '').strip()
                if x in ("", "--", "-", "NA", "nan"):
                    return None
                try:
                    return float(x)
                except:
                    # 有時候會有加上 + 或 - 字號
                    return float(re.sub(r'[^\d\.\-]', '', x)) if re.sub(r'[^\d\.\-]', '', x) != '' else None
            result[mapped] = s.map(to_float_str)
        elif mapped in ("volume", "trade_count", "amount"):
            def to_int_str(x):
                x = str(x).replace(',', '').replace('--','').strip()
                if x in ("", "NA", "nan"):
                    return None
                try:
                    # 有些成交股數欄位末尾帶有字元，先去非數字
                    cleaned = re.sub(r'[^\d\.\-]', '', x)
                    if cleaned == '':
                        return None
                    val = float(cleaned)
                    # 大數用整數表示
                    return int(val)
                except:
                    return None
            result[mapped] = s.map(to_int_str)
        else:
            # stock_code 或 stock_name
            result[mapped] = s

    # 加入 date 欄與缺少欄位填 None
    result['date'] = trade_date_iso
    # 保留並重新排列欄位順序，若欄缺補 None
    for c in OUTPUT_COLS:
        if c not in result.columns:
            result[c] = None
    result = result[OUTPUT_COLS]
    # 去除可能的空白 stock_code
    if 'stock_code' in result.columns:
        result['stock_code'] = result['stock_code'].astype(str).str.strip()
    return result

def try_json_fallback(date_ymd):
    """JSON 備援：掃描 data1..dataN 以尋找含收盤/開盤等欄位的資料表"""
    params = {"response":"json", "type":"ALLBUT0999", "date": date_ymd}
    try:
        r = requests.get(BASE_URL, params=params, headers=HEADERS, timeout=20)
        j = r.json()
    except Exception:
        return None
    for i in range(1, 16):
        fields_k = f"fields{i}"
        data_k = f"data{i}"
        fields = j.get(fields_k)
        rows = j.get(data_k)
        if not fields or not rows:
            continue
        # 檢查是否包含證券代號與收盤等關鍵欄位
        if any("證券" in f and "代" in f for f in fields) and any("收盤" in f for f in fields):
            df = pd.DataFrame(rows, columns=fields)
            return df
    return None

# --- 主程式 ---
def main():
    start_dt = datetime.fromisoformat(START)
    end_dt = datetime.fromisoformat(END)
    all_parts = []

    for d in daterange(start_dt, end_dt):
        ymd = d.strftime("%Y%m%d")
        iso = d.strftime("%Y-%m-%d")
        # 取 CSV
        txt = None
        for attempt in range(1, 4):
            try:
                txt = fetch_csv_text(ymd)
                break
            except Exception as e:
                time.sleep(1.5 * attempt)
        if txt is None:
            # CSV 無資料，嘗試 JSON 備援
            jdf = try_json_fallback(ymd)
            if jdf is None:
                print(f"[{iso}] 無資料（休市或 TWSE 未提供）。")
                continue
            df_raw = jdf
        else:
            df_raw = extract_market_table_from_csv_text(txt)
            if df_raw is None:
                # CSV 找不到合適表格，嘗試 JSON
                jdf = try_json_fallback(ymd)
                if jdf is None:
                    print(f"[{iso}] 找不到合適的表格（CSV/JSON 皆失敗）。")
                    continue
                df_raw = jdf

        parsed = map_and_clean(df_raw, iso)
        if parsed is None or parsed.shape[0] == 0:
            print(f"[{iso}] 解析後無有效資料。")
            continue
        print(f"[{iso}] 擷取到 {len(parsed)} 筆。")
        all_parts.append(parsed)

        # 禮貌等待避免太密集請求
        time.sleep(0.8)

    if not all_parts:
        print("整段期間無任何擷取結果，請檢查網路或改用 STOCK_DAY 批次抓取每支股票。")
        return

    result = pd.concat(all_parts, ignore_index=True)
    # 去重、排序
    result.drop_duplicates(subset=["stock_code", "date"], inplace=True)
    result.sort_values(["date", "stock_code"], inplace=True)
    # 輸出 CSV
    result.to_csv(OUTPUT_CSV, index=False, encoding="utf-8-sig")
    print(f"完成：已輸出 {OUTPUT_CSV}（共 {len(result)} 列）")

if __name__ == "__main__":
    main()
