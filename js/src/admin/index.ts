import app from 'flarum/admin/app';
import { registerEditorWidgets } from '../common/fofWidgets';

export { default as extend } from './extend';

const t = (key: string) => app.translator.trans(`ernestdefoe-moments.admin.${key}`);

app.initializers.add('ernestdefoe-moments', () => {
  // FoF's layout editor lists only widgets the admin registers too.
  registerEditorWidgets(app, 'ernestdefoe-moments', [
    { key: 'momentsLatest', icon: 'fas fa-feather-pointed', title: () => t('widgets.latest') },
    { key: 'momentsTopics', icon: 'fas fa-hashtag', title: () => t('widgets.topics') },
    { key: 'momentsCompose', icon: 'fas fa-pen', title: () => t('widgets.compose') },
  ]);
});
