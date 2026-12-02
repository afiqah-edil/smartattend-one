import cv2
import face_recognition
import requests
import time
import os

# ==========================================
# KONFIGURASI
# ==========================================
API_URL = 'http://localhost/smartattend/api/mark-attendance.php'
TOKEN = 'smartattend_secret_123'
FOLDER_DATASET = 'dataset_wajah'

# ==========================================
# PROSES 1: LOAD SEMUA DATASET WAJAH
# ==========================================
print("[INFO] Memuat turun dataset wajah dari folder...")

known_face_encodings = []
known_face_names = []
known_face_kp = [] # Kita simpan No KP

if not os.path.exists(FOLDER_DATASET):
    print(f"[ERROR] Folder {FOLDER_DATASET} tidak dijumpai!")
    exit()

for filename in os.listdir(FOLDER_DATASET):
    if filename.lower().endswith(('.jpg', '.jpeg', '.png')):
        try:
            # Ambil No KP dari nama fail (contoh: '110101-10-1111.jpg' -> '110101-10-1111')
            no_kp = os.path.splitext(filename)[0]
            
            image_path = os.path.join(FOLDER_DATASET, filename)
            image = face_recognition.load_image_file(image_path)
            encodings = face_recognition.face_encodings(image)

            if len(encodings) > 0:
                known_face_encodings.append(encodings[0])
                known_face_names.append(f"Pelajar KP {no_kp}")
                known_face_kp.append(no_kp)
                print(f" -> Berjaya load: {no_kp}")
            else:
                print(f" -> Gagal detect wajah dalam {filename}")

        except Exception as e:
            print(f" -> Skip {filename}: {e}")

print(f"[INFO] Selesai! {len(known_face_encodings)} wajah berjaya didaftarkan.")

# ==========================================
# PROSES 2: BUKA KAMERA
# ==========================================
video_capture = cv2.VideoCapture(0)
print("[INFO] Kamera dibuka. Tekan 'q' untuk keluar.")

process_this_frame = True
last_scan_time = time.time()

while True:
    ret, frame = video_capture.read()
    if not ret:
        break

    small_frame = cv2.resize(frame, (0, 0), fx=0.25, fy=0.25)
    rgb_small_frame = small_frame[:, :, ::-1]

    face_locations = []
    name = "Unknown"

    if process_this_frame and (time.time() - last_scan_time > 2):
        face_locations = face_recognition.face_locations(rgb_small_frame)
        face_encodings = face_recognition.face_encodings(rgb_small_frame, face_locations)

        for face_encoding in face_encodings:
            matches = face_recognition.compare_faces(known_face_encodings, face_encoding, tolerance=0.5)
            name = "Unknown"
            kp_untuk_hantar = ""
            
            if True in matches:
                first_match_index = matches.index(True)
                name = known_face_names[first_match_index]
                kp_untuk_hantar = known_face_kp[first_match_index]
                
                print(f"[AI] Wajah dikesan: {name}. Menghantar ke database...")
                
                payload = {'token': TOKEN, 'no_kp': kp_untuk_hantar}
                
                try:
                    response = requests.post(API_URL, data=payload)
                    result = response.json()
                    
                    if result['status'] == 'success':
                        print(f"[BERJAYA] {result['nama']} ({result['status_hadir']})")
                    elif result['status'] == 'info':
                        print(f"[INFO] {result['message']} - {result['nama']}")
                    else:
                        print(f"[GAGAL] {result['message']}")
                        
                except Exception as e:
                    print(f"[RALAT API] Pastikan XAMPP berjalan. {e}")
                    
                last_scan_time = time.time()

        process_this_frame = False
    else:
        process_this_frame = True

    for (top, right, bottom, left) in face_locations:
        top *= 4; right *= 4; bottom *= 4; left *= 4
        cv2.rectangle(frame, (left, top), (right, bottom), (0, 255, 0), 2)
        cv2.putText(frame, name, (left, top - 10), cv2.FONT_HERSHEY_SIMPLEX, 0.75, (0, 255, 0), 2)

    cv2.imshow('SmartAttend - FaceID AI', frame)

    if cv2.waitKey(1) & 0xFF == ord('q'):
        break

video_capture.release()
cv2.destroyAllWindows()