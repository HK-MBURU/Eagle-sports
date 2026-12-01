import { useState, useRef } from 'react';
import { useAuth } from '@/contexts/AuthContext';
import { profileAPI } from '@/services/api';
import Navigation from '@/components/Navigation';
import { Button } from '@/components/ui/button';
import { Camera, Trash2 } from 'lucide-react';
import { useToast } from '@/hooks/use-toast';

const initials = (name: string) =>
  name.split(' ').filter(Boolean).slice(0, 2).map(w => w[0].toUpperCase()).join('');

const NAVY = '#1a2d5a';

export default function Profile() {
  const { user, updateUser } = useAuth();
  const { toast } = useToast();
  const fileRef = useRef<HTMLInputElement>(null);
  const [preview, setPreview] = useState<string | null>(null);
  const [uploading, setUploading] = useState(false);
  const [removing, setRemoving] = useState(false);
  const [imgFailed, setImgFailed] = useState(false);

  if (!user) return null;

  const displaySrc = preview ?? (imgFailed ? null : user.avatar_url);
  const hasPhoto = !!displaySrc;

  const handleFileChange = async (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    if (!file) return;

    // Show local preview immediately
    const reader = new FileReader();
    reader.onload = ev => setPreview(ev.target?.result as string);
    reader.readAsDataURL(file);

    // Upload
    setUploading(true);
    try {
      const form = new FormData();
      form.append('avatar', file);
      const res = await profileAPI.uploadAvatar(form);
      if (res.success) {
        updateUser({ avatar_url: res.data.avatar_url });
        setPreview(null); // server URL will now be in user.avatar_url
        setImgFailed(false);
        toast({ title: 'Profile photo updated.' });
      }
    } catch (err: any) {
      toast({ title: 'Upload failed', description: err.message, variant: 'destructive' });
      setPreview(null);
    } finally {
      setUploading(false);
      if (fileRef.current) fileRef.current.value = '';
    }
  };

  const handleRemove = async () => {
    setRemoving(true);
    try {
      const res = await profileAPI.removeAvatar();
      if (res.success) {
        updateUser({ avatar_url: null });
        setPreview(null);
        toast({ title: 'Profile photo removed.' });
      }
    } catch (err: any) {
      toast({ title: 'Failed to remove photo', description: err.message, variant: 'destructive' });
    } finally {
      setRemoving(false);
    }
  };

  const roleBadge: Record<string, { label: string; color: string }> = {
    admin: { label: 'Admin', color: '#D43028' },
    editor: { label: 'Editor', color: '#2563eb' },
    general: { label: 'General', color: '#059669' },
    user: { label: 'Member', color: '#6b7280' },
  };
  const badge = roleBadge[user.role] ?? roleBadge.user;

  return (
    <>
      <Navigation />
      <div style={{ minHeight: '100vh', background: '#f8fafc', paddingTop: 80 }}>
        <div style={{ maxWidth: 480, margin: '48px auto', padding: '0 16px' }}>
          <div style={{
            background: '#fff', borderRadius: 16, boxShadow: '0 2px 16px rgba(0,0,0,0.07)',
            padding: '40px 32px', display: 'flex', flexDirection: 'column', alignItems: 'center', gap: 24,
          }}>
            {/* Avatar */}
            <div style={{ position: 'relative' }}>
              {hasPhoto ? (
                <img
                  src={displaySrc!}
                  alt={user.name}
                  onError={() => { setImgFailed(true); setPreview(null); }}
                  style={{ width: 120, height: 120, borderRadius: '50%', objectFit: 'cover', border: `4px solid ${NAVY}` }}
                />
              ) : (
                <div style={{
                  width: 120, height: 120, borderRadius: '50%', background: NAVY,
                  display: 'flex', alignItems: 'center', justifyContent: 'center',
                  fontSize: 40, fontWeight: 800, color: '#fff', border: `4px solid ${NAVY}`,
                }}>
                  {initials(user.name)}
                </div>
              )}

              {/* Camera button overlay */}
              <button
                onClick={() => fileRef.current?.click()}
                disabled={uploading}
                title="Change photo"
                style={{
                  position: 'absolute', bottom: 2, right: 2,
                  width: 32, height: 32, borderRadius: '50%',
                  background: NAVY, color: '#fff', border: '2px solid #fff',
                  display: 'flex', alignItems: 'center', justifyContent: 'center',
                  cursor: 'pointer', boxShadow: '0 1px 4px rgba(0,0,0,0.2)',
                }}
              >
                <Camera size={15} />
              </button>
            </div>

            {/* Hidden file input */}
            <input
              ref={fileRef}
              type="file"
              accept="image/jpeg,image/png,image/webp,image/gif"
              style={{ display: 'none' }}
              onChange={handleFileChange}
            />

            {/* User info */}
            <div style={{ textAlign: 'center' }}>
              <h1 style={{ fontSize: 24, fontWeight: 800, color: '#18181b', margin: 0 }}>{user.name}</h1>
              <p style={{ color: '#6b7280', fontSize: 14, marginTop: 4 }}>{user.email}</p>
              <span style={{
                display: 'inline-block', marginTop: 8, padding: '3px 12px',
                borderRadius: 999, fontSize: 12, fontWeight: 600,
                background: badge.color + '1a', color: badge.color,
              }}>
                {badge.label}
              </span>
            </div>

            {/* Actions */}
            <div style={{ display: 'flex', gap: 10, width: '100%' }}>
              <Button
                variant="outline"
                className="flex-1"
                onClick={() => fileRef.current?.click()}
                disabled={uploading || removing}
              >
                {uploading ? 'Uploading…' : 'Change Photo'}
              </Button>
              {(user.avatar_url || preview) && (
                <Button
                  variant="outline"
                  size="icon"
                  onClick={handleRemove}
                  disabled={uploading || removing}
                  title="Remove photo"
                  style={{ color: '#D43028', borderColor: '#fca5a5' }}
                >
                  <Trash2 size={16} />
                </Button>
              )}
            </div>

            <p style={{ fontSize: 12, color: '#9ca3af', textAlign: 'center', margin: 0 }}>
              Your photo appears next to your name on articles you write.
            </p>
          </div>
        </div>
      </div>
    </>
  );
}
