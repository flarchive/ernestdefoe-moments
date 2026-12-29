import app from 'flarum/admin/app';
import Extend from 'flarum/common/extenders';

/*
 * Moments' admin is its settings and permissions; moments themselves are
 * written and moderated on the forum.
 */
const t = (key: string) => app.translator.trans(`ernestdefoe-moments.admin.${key}`);
const s = (key: string) => `ernestdefoe-moments.${key}`;

export default [
  new Extend.Admin()
    .setting(() => ({ setting: s('show_nav'), type: 'boolean', label: t('settings.show_nav') }))
    .setting(() => ({ setting: s('char_limit'), type: 'number', min: 20, max: 5000, label: t('settings.char_limit') }))
    .setting(() => ({
      setting: s('default_privacy'),
      type: 'select',
      label: t('settings.default_privacy'),
      help: t('settings.default_privacy_help'),
      options: {
        public: t('settings.privacy_public'),
        followers: t('settings.privacy_followers'),
        private: t('settings.privacy_private'),
      },
      default: 'public',
    }))
    .setting(() => ({
      setting: s('edit_window'),
      type: 'number',
      min: 0,
      max: 525600,
      label: t('settings.edit_window'),
      help: t('settings.edit_window_help'),
    }))
    .setting(() => ({ setting: s('flood_seconds'), type: 'number', min: 0, max: 3600, label: t('settings.flood_seconds') }))
    .setting(() => ({ setting: s('max_media'), type: 'number', min: 1, max: 10, label: t('settings.max_media') }))
    .setting(() => ({ setting: s('image_max_kb'), type: 'number', min: 100, max: 51200, label: t('settings.image_max_kb') }))
    .setting(() => ({
      setting: s('video_max_mb'),
      type: 'number',
      min: 1,
      max: 1024,
      label: t('settings.video_max_mb'),
      help: t('settings.media_help'),
    }))
    .setting(() => ({ setting: s('voice_max_seconds'), type: 'number', min: 5, max: 900, label: t('settings.voice_max_seconds') }))
    .setting(() => ({ setting: s('giphy_key'), type: 'password', label: t('settings.giphy_key'), help: t('settings.giphy_key_help') }) as any)
    .setting(() => ({
      setting: s('giphy_rating'),
      type: 'select',
      label: t('settings.giphy_rating'),
      options: { g: 'G', pg: 'PG', 'pg-13': 'PG-13', r: 'R' },
      default: 'pg-13',
    }))
    .permission(() => ({ icon: 'fas fa-feather-pointed', label: t('permissions.view'), permission: 'moments.view', allowGuest: true }), 'view')
    .permission(() => ({ icon: 'fas fa-pen', label: t('permissions.post'), permission: 'moments.post' }), 'start')
    .permission(() => ({ icon: 'fas fa-reply', label: t('permissions.reply'), permission: 'moments.reply' }), 'reply')
    .permission(() => ({ icon: 'fas fa-photo-film', label: t('permissions.upload'), permission: 'moments.uploadMedia' }), 'start')
    .permission(() => ({ icon: 'fas fa-microphone', label: t('permissions.voice'), permission: 'moments.recordVoice' }), 'start')
    .permission(() => ({ icon: 'fas fa-film', label: t('permissions.gifs'), permission: 'moments.useGifs' }), 'start')
    .permission(() => ({ icon: 'fas fa-feather-pointed', label: t('permissions.moderate'), permission: 'moments.moderate' }), 'moderate'),
];
