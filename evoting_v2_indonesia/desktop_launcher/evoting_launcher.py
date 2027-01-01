#!/usr/bin/env python3
"""
Peluncur Desktop E-Voting OSIS & Pesantren Terpadu (v2.0)
Digunakan sebagai pembungkus aplikasi web PHP menjadi berkas Windows .EXE
menggunakan PyInstaller (--onefile --noconsole).
"""
import os
import shutil
import subprocess
import sys
import threading
import time
import urllib.request
import webbrowser
import tkinter as tk
from tkinter import messagebox

HOST = "127.0.0.1"
PORT = 8080
URL_APLIKASI = f"http://{HOST}:{PORT}/index.php"


def cari_folder_aplikasi() -> str:
    if getattr(sys, "frozen", False):
        dasar = os.path.dirname(sys.executable)
    else:
        dasar = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
    # Jika diletakkan di sebelah index.php atau satu tingkat di atas
    if os.path.isfile(os.path.join(dasar, "index.php")):
        return dasar
    induk = os.path.dirname(dasar)
    if os.path.isfile(os.path.join(induk, "index.php")):
        return induk
    return dasar


def cari_php_exe() -> str | None:
    ditemukan = shutil.which("php")
    if ditemukan:
        return ditemukan
    kandidat = [
        r"C:\xampp\php\php.exe",
        r"D:\xampp\php\php.exe",
        r"C:\laragon\bin\php\php-8.3\php.exe",
        r"C:\laragon\bin\php\php-8.2\php.exe",
        r"C:\php\php.exe",
    ]
    for path in kandidat:
        if os.path.isfile(path):
            return path
    return None


def buka_jendela_aplikasi(url: str) -> None:
    # Buka dalam mode jendela aplikasi (Edge/Chrome --app) jika tersedia
    for browser_path in [
        r"C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe",
        r"C:\Program Files\Microsoft\Edge\Application\msedge.exe",
        r"C:\Program Files\Google\Chrome\Application\chrome.exe",
        r"C:\Program Files (x86)\Google\Chrome\Application\chrome.exe",
    ]:
        if os.path.isfile(browser_path):
            subprocess.Popen([browser_path, f"--app={url}"])
            return
    webbrowser.open(url)


class AplikasiEVotingGUI:
    def __init__(self, root: tk.Tk) -> None:
        self.root = root
        self.root.title("E-Voting OSIS & Pesantren Terpadu v2.0")
        self.root.geometry("460x260")
        self.root.resizable(False, False)
        self.root.configure(bg="#f1f5f9")
        self.proses_php = None
        self.folder_app = cari_folder_aplikasi()
        self.php_exe = cari_php_exe()

        tk.Label(
            root,
            text="E-Voting OSIS & Pesantren Terpadu",
            font=("Segoe UI", 14, "bold"),
            bg="#0f766e",
            fg="#ffffff",
            pady=14,
        ).pack(fill="x")

        self.label_status = tk.Label(
            root,
            text="Menyiapkan layanan server lokal...",
            font=("Segoe UI", 10),
            bg="#f1f5f9",
            fg="#0f172a",
            pady=14,
        )
        self.label_status.pack(fill="x")

        self.label_info = tk.Label(
            root,
            text=f"Alamat: {URL_APLIKASI}\nFolder: {self.folder_app}",
            font=("Segoe UI", 8),
            bg="#f1f5f9",
            fg="#475569",
            justify="center",
        )
        self.label_info.pack(pady=4)

        bingkai = tk.Frame(root, bg="#f1f5f9")
        bingkai.pack(pady=16)

        self.btn_buka = tk.Button(
            bingkai,
            text="Buka Portal E-Voting",
            command=lambda: buka_jendela_aplikasi(URL_APLIKASI),
            bg="#0f766e",
            fg="#ffffff",
            font=("Segoe UI", 10, "bold"),
            padx=16,
            pady=8,
            relief="flat",
            state="disabled",
        )
        self.btn_buka.pack(side="left", padx=6)

        tk.Button(
            bingkai,
            text="Keluar & Hentikan Server",
            command=self.tutup_aplikasi,
            bg="#b91c1c",
            fg="#ffffff",
            font=("Segoe UI", 10, "bold"),
            padx=14,
            pady=8,
            relief="flat",
        ).pack(side="left", padx=6)

        self.root.protocol("WM_DELETE_WINDOW", self.tutup_aplikasi)
        threading.Thread(target=self.jalankan_server, daemon=True).start()

    def jalankan_server(self) -> None:
        if not self.php_exe:
            self.label_status.config(
                text="PHP tidak ditemukan! Pasang XAMPP/Laragon terlebih dahulu.",
                fg="#b91c1c",
            )
            messagebox.showerror(
                "PHP Tidak Ditemukan",
                "Aplikasi membutuhkan PHP 8+ (dari XAMPP atau Laragon).\n"
                "Pastikan C:\\xampp\\php\\php.exe tersedia atau tambahkan PHP ke PATH Windows.",
            )
            return

        creationflags = getattr(subprocess, "CREATE_NO_WINDOW", 0)
        try:
            self.proses_php = subprocess.Popen(
                [self.php_exe, "-S", f"{HOST}:{PORT}", "-t", self.folder_app],
                stdout=subprocess.DEVNULL,
                stderr=subprocess.DEVNULL,
                creationflags=creationflags,
            )
        except Exception as e:
            self.label_status.config(text=f"Gagal memulai server: {e}", fg="#b91c1c")
            return

        # Tunggu hingga server merespons
        siap = False
        for _ in range(20):
            try:
                with urllib.request.urlopen(URL_APLIKASI, timeout=1):
                    siap = True
                    break
            except Exception:
                time.sleep(0.3)

        if siap:
            self.label_status.config(
                text="Server Lokal Aktif — Portal Siap Digunakan",
                fg="#15803d",
            )
            self.btn_buka.config(state="normal")
            buka_jendela_aplikasi(URL_APLIKASI)
        else:
            self.label_status.config(
                text="Server berjalan, namun halaman belum merespons. Periksa MySQL.",
                fg="#b45309",
            )
            self.btn_buka.config(state="normal")

    def tutup_aplikasi(self) -> None:
        if self.proses_php and self.proses_php.poll() is None:
            self.proses_php.terminate()
            try:
                self.proses_php.wait(timeout=3)
            except Exception:
                self.proses_php.kill()
        self.root.destroy()


if __name__ == "__main__":
    akar = tk.Tk()
    AplikasiEVotingGUI(akar)
    akar.mainloop()
