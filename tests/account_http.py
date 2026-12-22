#!/usr/bin/env python3
"""Disposable localhost tests. Test server must enable MAIL_TEST_OUTBOX."""
import sys, json, re, time, http.cookiejar
from pathlib import Path
from urllib import request, parse, error
BASE=sys.argv[1].rstrip('/')
if parse.urlparse(BASE).hostname not in ('localhost','127.0.0.1','::1'): raise SystemExit('Only disposable localhost servers are supported.')
OUTBOX=Path(sys.argv[2]);checks=0
class Client:
 def __init__(self): self.opener=request.build_opener(request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
 def req(self,path='/',data=None):
  if isinstance(data,dict): data=parse.urlencode(data).encode()
  try:
   with self.opener.open(request.Request(BASE+path,data=data)) as r:return r.status,r.read().decode(),r.headers,r.url
  except error.HTTPError as r:return r.code,r.read().decode(),r.headers,r.url
 def token(self,path='/index.php?page=auth'):
  body=self.req(path)[1];m=re.search(r'name="csrf" value="([a-f0-9]+)"',body);assert m,body[:300];return m[1]
 def post(self,action,values=None,path='/index.php?page=account'):
  return self.req(path,dict(values or {},action=action,csrf=self.token(path)))
 def login(self,email,password):return self.post('login',{'email':email,'password':password},'/index.php?page=auth')
def check(value,label):
 global checks
 if not value:raise AssertionError(label)
 checks+=1;print('PASS:',label)
def token_for(email):
 rows=[json.loads(x) for x in OUTBOX.read_text().splitlines()]
 row=next(r for r in reversed(rows) if r['to']==email)
 return re.search(r'token=([a-f0-9]{64})',row['body'])[1]
suffix=str(time.time_ns());email='account-'+suffix+'@test.invalid';pw='HttpAccount!2026';newpw='HttpChanged!2026'
a=Client();b=Client();anon=Client()
check('page=auth' in anon.req('/index.php?page=account')[3],'Hesap ayarları giriş gerektirir')
reg=a.post('register',{'name':'Account Test','email':email,'password':pw},'/index.php?page=auth&mode=register')
check('Merhaba' in reg[1],'Geçici hesap oluşturulur')
check(OUTBOX.exists(),'Test e-postası yerel test kutusuna yazılır')
verify=token_for(email);vpath='/index.php?page=auth&mode=verify&token='+verify
check('henüz doğrulanmamış' in a.req('/index.php?page=account')[1],'Başlangıçta adres doğrulanmamış')
check('E-postanızı doğrulayın' in anon.req(vpath)[1],'Doğrulama GET isteği onay ekranını açar')
check('henüz doğrulanmamış' in a.req('/index.php?page=account')[1],'Bağlantıyı açmak tek başına değişiklik yapmaz')
check('no-referrer' in anon.req(vpath)[2].get('Referrer-Policy',''),'Tek kullanımlık bağlantıda referrer kapalı')
confirmed=anon.post('verify',{'token':verify},vpath)
check('E-posta adresiniz doğrulandı' in confirmed[1],'POST onayı e-postayı doğrular')
check('adresiniz doğrulanmış' in a.req('/index.php?page=account')[1],'Doğrulama hesapta görünür')
check('geçersiz veya süresi dolmuş' in anon.req(vpath)[1],'Kullanılmış doğrulama bağlantısı reddedilir')
b.login(email,pw)
check('Mevcut parolanız hatalı' in a.post('sessions_revoke',{'current_password':'wrong'})[1],'Oturum iptali mevcut parolayı kontrol eder')
check('kapatıldı' in a.post('sessions_revoke',{'current_password':pw})[1],'Diğer oturumları kapat işlemi başarılı')
check(b.req('/api.php')[0]==401,'İkinci tarayıcı oturumu geçersiz')
check(a.req('/api.php')[0]==200,'Mevcut tarayıcı oturumu korunur')
wrong=a.req('/index.php?page=account',{'action':'account_delete','csrf':'invalid','current_password':pw,'confirmation':'HESABIMI SİL'})
check('Güvenlik doğrulaması başarısız' in wrong[1] and a.req('/api.php')[0]==200,'Hesap silme CSRF kontrolü')
check('eşleşmiyor' in a.post('password_change',{'current_password':pw,'new_password':newpw,'password_repeat':'mismatch'})[1],'Parola tekrarı sunucuda doğrulanır')
b.login(email,pw)
check('Parolanız güncellendi' in a.post('password_change',{'current_password':pw,'new_password':newpw,'password_repeat':newpw})[1],'Parola değiştirme başarılı')
check(b.req('/api.php')[0]==401,'Parola değişimi diğer oturumları düşürür')
check('E-posta veya parola hatalı' in b.login(email,pw)[1],'Eski parola ile giriş reddedilir')
check('Merhaba' in b.login(email,newpw)[1],'Yeni parola ile giriş başarılı')
# Password reset must not expose whether an address is registered.
fpath='/index.php?page=auth&mode=forgot'
unknown=anon.post('forgot',{'email':'absent-'+suffix+'@test.invalid'},fpath)[1]
known=anon.post('forgot',{'email':email},fpath)[1]
notice='Adres kayıtlıysa ve e-posta hizmeti etkinse'
check(notice in unknown and notice in known,'Parola isteği hesap varlığını mesajda açıklamaz')
reset=token_for(email);rpath='/index.php?page=auth&mode=reset&token='+reset
check('Yeni parolanızı belirleyin' in anon.req(rpath)[1],'Parola yenileme formu açılır')
resetpw='HttpResetOnly!2026'
check('Parolanız yenilendi' in anon.post('reset',{'token':reset,'password':resetpw},rpath)[1],'E-posta bağlantısından parola yenilenir')
check(a.req('/api.php')[0]==401 and b.req('/api.php')[0]==401,'Parola sıfırlama tüm cihazları düşürür')
check('geçersiz veya süresi dolmuş' in anon.req(rpath)[1],'Parola bağlantısı ikinci kez kullanılamaz')
a.login(email,resetpw)
newemail='updated-'+suffix+'@test.invalid'
change=a.post('account_update',{'name':'Updated Test','email':newemail,'current_password':resetpw})
check('bilgileriniz güncellendi' in change[1],'Hesap adı ve e-posta güncellenir')
check('henüz doğrulanmamış' in change[1],'E-posta değişiminde doğrulama sıfırlanır')
check('E-posta veya parola hatalı' in b.login(email,resetpw)[1],'Eski e-posta giriş için geçersiz')
check('Merhaba' in b.login(newemail,resetpw)[1],'Yeni e-posta ile giriş yapılır')
export=a.post('account_export',{'current_password':resetpw})
check('attachment' in export[2].get('Content-Disposition','') and json.loads(export[1])['account']['email']==newemail,'Hesap verileri JSON dosyası olarak indirilir')
check('parolanız hatalı' in a.post('account_export',{'current_password':'wrong'})[1],'Veri indirme mevcut parola gerektirir')
check('Onay alanına' in a.post('account_delete',{'current_password':resetpw,'confirmation':'no'})[1],'Kalıcı silme metin onayı gerektirir')
check('Hesabınız ve ilişkili verileriniz silindi' in a.post('account_delete',{'current_password':resetpw,'confirmation':'HESABIMI SİL'})[1],'Hesap silme başarılı')
check(b.req('/api.php')[0]==401,'Hesap silme tüm oturumları geçersiz yapar')
check('E-posta veya parola hatalı' in b.login(newemail,resetpw)[1],'Silinmiş hesap giriş yapamaz')
print(f'\n{checks} hesap HTTP kontrolü başarılı.')
