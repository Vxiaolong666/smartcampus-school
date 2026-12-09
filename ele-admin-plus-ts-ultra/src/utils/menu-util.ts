import { mapTree, isExternalLink } from 'ele-admin-plus';
import type { MenuItem } from 'ele-admin-plus/es/ele-pro-layout/types';
import type { Menu } from '@/api/system/menu/model';
/** 直接指定菜单数据 */
const USER_MENUS: Menu[] | null = null;

/**
 * 菜单数据处理为 EleProLayout 所需要的格式
 * @param data 菜单数据
 * @param childField 子级的字段名称
 */
function formatMenus(
  data: Menu[],
  childField: keyof Menu = 'children'
): UserMenuResult {
  let homePath: string | undefined;
  let homeTitle: string | undefined;
  const menus = mapTree<Menu, MenuItem>(
    data,
    (item) => {
      const meta = parseMenuMeta(item);
      const menu: MenuItem = {
        path: item.path,
        component: item.component,
        redirect: meta.routeRedirect,
        name: meta.routeName,
        meta
      };
      // 记录主页地址
      if (
        !homePath &&
        menu.path &&
        meta.openType !== 'external' &&
        !isExternalLink(menu.path) &&
        (menu.component || meta.openType === 'iframe')
      ) {
        homePath = menu.path;
        homeTitle = meta.title;
      }
      // 目录未指定 redirect 时自动添加
      const childPath = (item[childField] as Menu[])?.find?.((child) => {
        if (!child.path || isExternalLink(child.path)) {
          return false;
        }
        const { openType, hide } = parseMenuMeta(child);
        return openType !== 'external' && !hide;
      })?.path;
      if (childPath) {
        if (
          !menu.redirect &&
          !menu.component &&
          meta.openType !== 'iframe' &&
          meta.openType !== 'external' &&
          !isExternalLink(menu.path)
        ) {
          menu.redirect = childPath;
        }
        // 目录未指定 path 时自动添加
        if (!menu.path) {
          menu.path = childPath.substring(0, childPath.lastIndexOf('/'));
        }
      }
      if (!menu.path) {
        console.error('菜单path不能为空且要唯一:', item);
        return;
      }
      return menu;
    },
    childField
  );
  return { menus, homePath, homeTitle };
}

/**
 * 菜单元数据格式处理
 * @param item 菜单数据
 */
function parseMenuMeta(item: Menu) {
  const { title, icon, hide, meta } = item;
  const result: Record<string, any> = { title, icon, hide: !!hide };
  try {
    const obj = meta && typeof meta === 'string' ? JSON.parse(meta) : meta;
    if (obj && typeof obj === 'object') {
      Object.assign(result, obj);
    }
  } catch (e) {
    console.error(e);
  }
  return result;
}

/**
 * 处理用户菜单数据
 * @param userMenu 用户菜单
 */
export function formatUserMenu(userMenu: Menu[]): UserMenuResult {
  return formatMenus(USER_MENUS ?? userMenu);
}

export interface UserMenuResult {
  /** 菜单数据(EleProLayout 所需要的格式) */
  menus?: MenuItem[];
  /** 主页地址 */
  homePath?: string;
  /** 主页标题 */
  homeTitle?: string;
}
