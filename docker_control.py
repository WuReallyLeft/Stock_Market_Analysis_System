import os
import subprocess

# 容器名稱對應
PHP_CONTAINER = "laravel-php"
MYSQL_CONTAINER = "laravel-db"

def clear_screen():
    os.system('cls' if os.name == 'nt' else 'clear')

def pause():
    input("按 Enter 返回選單...")

def start_containers():
    print("啟動所有容器...")
    subprocess.run(["docker", "compose", "up", "-d"])
    pause()

def stop_containers():
    print("停止所有容器...")
    subprocess.run(["docker", "compose", "down"])
    pause()

def restart_containers():
    print("重啟所有容器...")
    subprocess.run(["docker", "compose", "down"])
    subprocess.run(["docker", "compose", "up", "-d"])
    pause()

def show_status():
    subprocess.run(["docker", "ps"])
    pause()

def enter_php():
    subprocess.run(["docker", "exec", "-it", PHP_CONTAINER, "bash"])

def enter_mysql():
    subprocess.run(["docker", "exec", "-it", MYSQL_CONTAINER, "bash"])

def menu():
    while True:
        clear_screen()
        print("===============================")
        print("      Docker 容器管理選單")
        print("===============================")
        print("1. 啟動所有容器")
        print("2. 停止所有容器")
        print("3. 重啟所有容器")
        print("4. 查看容器狀態")
        print("5. 進入 PHP 容器 bash")
        print("6. 進入 MySQL 容器 bash")
        print("7. 退出")
        choice = input("請輸入選項 (1-7): ").strip()

        if choice == "1":
            start_containers()
        elif choice == "2":
            stop_containers()
        elif choice == "3":
            restart_containers()
        elif choice == "4":
            show_status()
        elif choice == "5":
            enter_php()
        elif choice == "6":
            enter_mysql()
        elif choice == "7":
            print("退出")
            break
        else:
            print("請輸入有效選項 (1-7)")
            input("按 Enter 繼續...")

if __name__ == "__main__":
    menu()
