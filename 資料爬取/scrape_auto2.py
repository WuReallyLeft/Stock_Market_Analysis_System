import requests
from bs4 import BeautifulSoup
import pandas as pd
import json

URL = "https://isin.twse.com.tw/isin/C_public.jsp?strMode=2"
HEADERS = {"User-Agent": "Mozilla/5.0"}

def fetch_stock_info():
    resp = requests.get(URL, headers=HEADERS, timeout=20)
    resp.encoding = 'big5'  # 使用 big5 解碼
    soup = BeautifulSoup(resp.text, 'html.parser')
    table = soup.find('table', {'class': 'h4'})
    if not table:
        raise RuntimeError("無法找到資料表格。請確認網頁結構。")

    rows = table.find_all('tr')[1:]  # 跳過標頭
    records = []
    for tr in rows:
        cells = tr.find_all('td')
        if len(cells) != 7:
            continue
        # 第一欄通常是「代號＋全名」
        code_name = cells[0].get_text(strip=True).split('\u3000')
        if len(code_name) != 2:
            continue
        code, name = code_name
        listing_date = cells[2].get_text(strip=True)  # 上市日
        industry = cells[4].get_text(strip=True)      # 產業類別

        records.append({
            "stock_code": code,
            "company_name": name,
            "industry": industry,
            "listing_date": listing_date
        })

    return pd.DataFrame(records)

def main():
    df = fetch_stock_info()
    df.to_csv("twse_stock_basic_info.csv", index=False, encoding="utf-8-sig")
    with open("twse_stock_basic_info.json", "w", encoding="utf-8") as f:
        json.dump(df.to_dict(orient="records"), f, ensure_ascii=False, indent=2)
    print(f"已抓取 {len(df)} 筆資料，輸出 CSV/JSON 檔。")

if __name__ == "__main__":
    main()
