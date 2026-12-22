import app from 'flarum/forum/app';
import { extend } from 'flarum/common/extend';
import Link from 'flarum/common/components/Link';
import type ItemList from 'flarum/common/utils/ItemList';
import TagLinkButton from 'ext:flarum/tags/forum/components/TagLinkButton';
import TagsPage from 'ext:flarum/tags/forum/components/TagsPage';
import type Tag from 'ext:flarum/tags/common/models/Tag';
import type Mithril from 'mithril';

app.initializers.add('datlechin-discussion-count', () => {
  extend(TagLinkButton.prototype, 'linkItems', function (items: ItemList<Mithril.Children>, tag?: Tag) {
    if (!tag) return;

    items.add('discussionCount', <span className="Button-badge">{tag.discussionCount()}</span>, 80);
  });

  // The tile has no item list, so the count is added to the vnodes it returns.
  extend(TagsPage.prototype, 'tagTileView', function (vnode: Mithril.Vnode, tag: Tag) {
    const name = find(vnode, (node) => hasClass(node, 'TagTile-name'));

    if (name) appendCount(name, tag);

    const children = find(vnode, (node) => hasClass(node, 'TagTile-children'));
    const childTags = new Map<string, Tag>();

    for (const child of tag.children() || []) {
      if (child) childTags.set(app.route.tag(child), child);
    }

    if (children) {
      findAll(children, (node) => node.tag === Link).forEach((link) => {
        const child = childTags.get(link.attrs.href);

        if (child) appendCount(link, child);
      });
    }
  });
});

function appendCount(vnode: Mithril.Vnode<any>, tag: Tag): void {
  vnode.children = [...((vnode.children as Mithril.ChildArray) || []), m.fragment({}, ` (${tag.discussionCount()})`)];
}

function hasClass(vnode: Mithril.Vnode<any>, className: string): boolean {
  return typeof vnode.attrs?.className === 'string' && vnode.attrs.className.split(' ').includes(className);
}

function find(children: Mithril.Children, test: (vnode: Mithril.Vnode<any>) => boolean): Mithril.Vnode<any> | undefined {
  return findAll(children, test)[0];
}

function findAll(children: Mithril.Children, test: (vnode: Mithril.Vnode<any>) => boolean): Mithril.Vnode<any>[] {
  if (Array.isArray(children)) return children.flatMap((child) => findAll(child, test));

  if (!children || typeof children !== 'object') return [];

  const vnode = children as Mithril.Vnode<any>;

  return test(vnode) ? [vnode] : findAll(vnode.children as Mithril.Children, test);
}
