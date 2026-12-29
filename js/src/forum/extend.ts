import Extend from 'flarum/common/extenders';
import UserPageResolver from 'flarum/forum/resolvers/UserPageResolver';
import Moment from './models/Moment';
import { notificationTypes } from './notifications';

const page = (name: 'MomentsPage' | 'MomentPage' | 'UserMomentsPage') => () => import('./ui').then((mod) => ({ default: mod[name] }));

export default [
  new Extend.Routes()
    .add('moments.index', '/moments', page('MomentsPage'))
    .add('moments.show', '/moments/:id', page('MomentPage'))
    .add('user.moments', '/u/:username/moments', page('UserMomentsPage'), UserPageResolver as any),

  new Extend.Store().add('moments', Moment),

  Object.entries(notificationTypes).reduce((ext, [type, component]) => ext.add(type, component), new Extend.Notification()),
];
