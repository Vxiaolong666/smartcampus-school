<!-- 菜单编辑弹窗 -->
<template>
  <ele-modal
    form
    :width="820"
    :title="isUpdate ? '修改菜单' : '添加菜单'"
    :loading="loading"
    v-bind="modalProps"
  >
    <el-form
      ref="formRef"
      :model="form"
      :rules="rules"
      label-width="100px"
      :validate-on-rule-change="false"
      @submit.prevent=""
    >
      <el-row :gutter="16">
        <el-col :sm="12" :xs="24">
          <el-form-item label="上级菜单">
            <menu-select v-model="form.parentId" />
          </el-form-item>
          <el-form-item label="菜单名称" prop="title">
            <el-input
              clearable
              :maxlength="20"
              v-model="form.title"
              placeholder="请输入菜单名称"
            />
          </el-form-item>
        </el-col>
        <el-col :sm="12" :xs="24">
          <el-form-item label="菜单类型">
            <el-radio-group
              v-model="form.menuType"
              @change="handleMenuTypeChange"
            >
              <el-radio value="M" label="目录" />
              <el-radio value="C" label="菜单" />
              <el-radio value="F" label="按钮" />
            </el-radio-group>
          </el-form-item>
          <el-form-item>
            <template #label>
              <tip-icon>
                <div>组件：打开`views`下面的组件；</div>
                <div>内嵌：用 iframe 内嵌其它链接或页面组件；</div>
                <div>外链：跳转到外部链接或静态页面；</div>
              </tip-icon>
              <span>打开方式</span>
            </template>
            <el-radio-group
              v-model="form.openType"
              :disabled="form.menuType === 'M' || form.menuType === 'F'"
              @change="handleOpenTypeChange"
            >
              <el-radio value="component" label="组件" />
              <el-radio value="iframe" label="内嵌" />
              <el-radio value="external" label="外链" />
            </el-radio-group>
          </el-form-item>
        </el-col>
      </el-row>
      <el-divider style="margin: 4px 0 18px 0; opacity: 0.6" />
      <el-row :gutter="16">
        <el-col :sm="12" :xs="24">
          <el-form-item label="菜单图标">
            <icon-select
              clearable
              filterable="popper"
              :popper-width="460"
              :popper-height="388"
              :popper-options="{ strategy: 'fixed' }"
              placeholder="请选择图标"
              v-model="form.icon"
              :disabled="form.menuType === 'F'"
            />
          </el-form-item>
        </el-col>
        <el-col :sm="12" :xs="24">
          <el-form-item label="权限标识" prop="authority">
            <el-input
              clearable
              v-model="form.authority"
              placeholder="请输入权限标识"
              :disabled="
                form.menuType === 'M' ||
                (form.menuType === 'C' && form.openType === 'external')
              "
            />
          </el-form-item>
        </el-col>
        <el-col :sm="12" :xs="24">
          <el-form-item prop="path">
            <template #label>
              <tip-icon v-if="form.openType === 'external'">
                <div>外部链接：需要以`http(s)://`开头；</div>
                <div>静态页面：如 public 下静态文件`/help.html`；</div>
              </tip-icon>
              <span>{{
                form.openType === 'external' ? '外链地址' : '菜单地址'
              }}</span>
            </template>
            <el-input
              clearable
              :maxlength="200"
              v-model="form.path"
              :disabled="form.menuType === 'F'"
              :placeholder="
                form.openType === 'external'
                  ? '请输入外链地址'
                  : '请输入菜单地址'
              "
            />
          </el-form-item>
        </el-col>
        <el-col :sm="12" :xs="24">
          <el-form-item prop="routePath">
            <template #label>
              <tip-icon>
                <div>路由注册地址，默认同菜单地址，</div>
                <div v-if="form.openType === 'iframe'">
                  例如从路径参数获取内嵌地址：`/my-iframe/:url/:title`
                </div>
                <div v-else>例如增加可选路径参数：`/user/detail/:id?`</div>
              </tip-icon>
              <span>路由地址</span>
            </template>
            <el-input
              clearable
              :maxlength="100"
              v-model="form.routePath"
              :disabled="
                form.menuType === 'M' ||
                form.menuType === 'F' ||
                form.openType === 'external'
              "
              placeholder="默认同菜单地址"
            />
          </el-form-item>
        </el-col>
        <el-col :sm="12" :xs="24">
          <el-form-item prop="component">
            <template #label>
              <tip-icon v-if="form.openType === 'iframe'">
                <div>内嵌外部链接：需要以`http(s)://`开头；</div>
                <div>内嵌静态页面：如 public 下静态文件`/help.html`；</div>
                <div>内嵌其它路由：如`/system/user`；</div>
                <div>内嵌 views 组件：以`c://`开头，如`c://system/user`；</div>
                <div>还可使用路由路径参数动态传递，此时可不设置内嵌地址；</div>
                <div>内嵌 views 组件也是 iframe 形式而非常规的 SPA 形式</div>
              </tip-icon>
              <span>{{
                form.openType === 'iframe' ? '内嵌地址' : '组件路径'
              }}</span>
            </template>
            <el-input
              clearable
              :maxlength="100"
              v-model="form.component"
              :disabled="
                form.menuType === 'M' ||
                form.menuType === 'F' ||
                form.openType === 'external'
              "
              :placeholder="
                form.openType === 'iframe' ? '请输入内嵌地址' : '请输入组件路径'
              "
            />
          </el-form-item>
        </el-col>
        <el-col :sm="12" :xs="24">
          <el-form-item label="是否展示">
            <el-switch
              inline-prompt
              active-text="是"
              inactive-text="否"
              v-model="form.visible"
              :disabled="form.menuType === 'F'"
            />
            <tip-icon
              content="选择不展示只注册路由不展示在侧栏"
              :icon-style="{ margin: '0 0 0 12px' }"
            />
          </el-form-item>
        </el-col>
        <el-col :sm="12" :xs="24">
          <el-form-item>
            <template #label>
              <tip-icon content="不展示的菜单打开时设置选中的侧栏菜单地址" />
              <span>选中菜单</span>
            </template>
            <el-input
              clearable
              :maxlength="200"
              v-model="form.active"
              :disabled="
                form.menuType === 'M' ||
                form.menuType === 'F' ||
                form.openType === 'external'
              "
              placeholder="请输入选中菜单地址"
            />
          </el-form-item>
        </el-col>
        <el-col :sm="12" :xs="24">
          <el-form-item label="外层布局">
            <el-radio-group
              v-model="form.layout"
              :disabled="
                form.menuType === 'M' ||
                form.menuType === 'F' ||
                form.openType === 'iframe' ||
                form.openType === 'external'
              "
            >
              <el-radio :value="true" label="需要" />
              <el-radio :value="false" label="不需要" />
            </el-radio-group>
          </el-form-item>
        </el-col>
        <el-col :sm="12" :xs="24">
          <el-form-item label="打开位置">
            <el-radio-group
              v-model="form.openTarget"
              :disabled="form.menuType === 'M' || form.menuType === 'F'"
            >
              <el-radio value="_slef" label="当前窗口" />
              <el-radio value="_blank" label="新窗口" />
            </el-radio-group>
          </el-form-item>
        </el-col>
        <el-col :sm="12" :xs="24">
          <el-form-item>
            <template #label>
              <tip-icon content="开启 KeepAlive 时单独设置此页面是否缓存" />
              <span>是否缓存</span>
            </template>
            <el-radio-group
              v-model="form.keepAlive"
              :disabled="
                form.menuType === 'M' ||
                form.menuType === 'F' ||
                form.openType === 'external'
              "
            >
              <el-radio :value="true" label="缓存" />
              <el-radio :value="false" label="不缓存" />
            </el-radio-group>
          </el-form-item>
        </el-col>
        <el-col :sm="12" :xs="24">
          <el-form-item label="目录展示方式">
            <el-radio-group
              v-model="form.parentGroup"
              :disabled="form.menuType !== 'M'"
            >
              <el-radio :value="false" label="展开折叠" />
              <el-radio :value="true" label="分组标题" />
            </el-radio-group>
          </el-form-item>
        </el-col>
        <el-col :sm="12" :xs="24">
          <el-form-item label="排序号" prop="sortNumber">
            <el-input-number
              :min="0"
              :max="99999"
              v-model="form.sortNumber"
              placeholder="请输入排序号"
              controls-position="right"
              class="ele-fluid"
            />
          </el-form-item>
        </el-col>
      </el-row>
      <el-form-item label="路由元数据" prop="meta">
        <el-input
          :rows="3"
          type="textarea"
          :maxlength="200"
          v-model="form.meta"
          placeholder="请输入JSON格式的路由元数据"
        />
      </el-form-item>
    </el-form>
    <template #footer>
      <btn-items
        :items="[
          { preset: 'cancel', onClick: () => handleCancel() },
          { preset: 'save', onClick: () => save() }
        ]"
      />
    </template>
  </ele-modal>
</template>

<script lang="ts" setup>
  import { ref, computed } from 'vue';
  import type { FormInstance, FormRules } from 'element-plus';
  import { EleMessage, isExternalLink, useModal } from 'ele-admin-plus';
  import { useFormData } from '@/utils/use-form-data';
  import MenuSelect from './menu-select.vue';
  import TipIcon from './tip-icon.vue';
  import { addMenu, updateMenu } from '@/api/system/menu';
  import type { Menu } from '@/api/system/menu/model';

  const props = defineProps<{
    /** 修改回显的数据 */
    data?: Menu | null;
    /** 添加时上级菜单id */
    parentId?: number;
  }>();

  const emit = defineEmits<{
    (e: 'done'): void;
  }>();

  const { modalProps, closeModal } = useModal();

  /** 是否是修改 */
  const isUpdate = ref(false);

  /** 提交状态 */
  const loading = ref(false);

  /** 表单实例 */
  const formRef = ref<FormInstance | null>(null);

  /** 表单数据 */
  const [form, _resetFields, assignFields] = useFormData<Menu>({
    menuId: void 0,
    parentId: props.parentId,
    title: '',
    menuType: 'M',
    openType: 'component',
    icon: '',
    authority: '',
    path: '',
    routePath: '',
    component: '',
    visible: true,
    active: '',
    layout: true,
    openTarget: '_slef',
    keepAlive: true,
    parentGroup: false,
    sortNumber: void 0,
    meta: ''
  });

  /** 表单验证规则 */
  const rules = computed<FormRules>(() => {
    const obj: FormRules = {
      title: [
        {
          required: true,
          type: 'string',
          message: '请输入菜单名称',
          trigger: 'blur'
        }
      ],
      sortNumber: [
        {
          required: true,
          type: 'number',
          message: '请输入排序号',
          trigger: 'blur'
        }
      ],
      routePath: [
        {
          type: 'string',
          validator: (_rule: any, value: string, callback: any) => {
            if (value) {
              if (value === '/') {
                callback('路由地址不能为 /');
                return;
              }
              if (!value.startsWith('/')) {
                callback('路由地址需要以 / 开头');
                return;
              }
              if (value.startsWith('//:')) {
                callback('请输入合法的路由地址');
                return;
              }
            }
            callback();
          },
          trigger: 'blur'
        }
      ],
      meta: [
        {
          type: 'string',
          validator: (_rule: any, value: string, callback: any) => {
            if (value) {
              const msg = '请输入正确的 JSON 格式';
              try {
                const obj = JSON.parse(value);
                if (obj == null || typeof obj !== 'object') {
                  callback(msg);
                  return;
                }
              } catch (_e) {
                callback(msg);
                return;
              }
            }
            callback();
          },
          trigger: 'blur'
        }
      ]
    };
    if (form.menuType !== 'F') {
      obj.path = [
        {
          required: true,
          type: 'string',
          message:
            form.openType === 'external' ? '请输入外链地址' : '请输入菜单地址',
          trigger: 'blur'
        },
        {
          type: 'string',
          validator: (_rule: any, value: string, callback: any) => {
            if (value && form.openType !== 'external') {
              if (value === '/') {
                callback('菜单地址不能为 /');
                return;
              }
              if (!value.startsWith('/')) {
                callback('菜单地址需要以 / 开头');
                return;
              }
              if (value.startsWith('//:')) {
                callback('请输入合法的菜单地址');
                return;
              }
            }
            callback();
          },
          trigger: 'blur'
        }
      ];
      if (form.menuType === 'C') {
        if (form.openType === 'component') {
          obj.component = [
            {
              required: true,
              type: 'string',
              message: '请输入组件路径',
              trigger: 'blur'
            }
          ];
        } else if (form.openType === 'iframe') {
          obj.component = [
            {
              type: 'string',
              validator: (_rule: any, value: string, callback: any) => {
                if (value) {
                  if (value === form.routePath) {
                    callback('内嵌地址不能和路由地址相同');
                    return;
                  }
                  if (value === form.path) {
                    callback('内嵌地址不能和菜单地址相同');
                    return;
                  }
                }
                callback();
              },
              trigger: 'blur'
            }
          ];
        }
      }
    } else {
      obj.authority = [
        {
          required: true,
          type: 'string',
          message: '请输入权限标识',
          trigger: 'blur'
        }
      ];
    }
    return obj;
  });

  /** 关闭弹窗 */
  const handleCancel = () => {
    closeModal();
  };

  /** 菜单类型选择改变 */
  const handleMenuTypeChange = () => {
    if (form.menuType === 'M') {
      form.openType = 'component';
      form.authority = '';
      form.routePath = '';
      form.component = '';
      form.active = '';
      form.layout = true;
      form.openTarget = '_slef';
      form.keepAlive = true;
    } else if (form.menuType === 'C') {
      if (form.openType === 'iframe') {
        form.layout = true;
      } else if (form.openType === 'external') {
        form.authority = '';
        form.component = '';
        form.active = '';
        form.layout = true;
        form.keepAlive = true;
      }
      form.parentGroup = false;
    } else {
      form.openType = 'component';
      form.icon = '';
      form.path = '';
      form.routePath = '';
      form.component = '';
      form.visible = true;
      form.active = '';
      form.layout = true;
      form.openTarget = '_slef';
      form.keepAlive = true;
      form.parentGroup = false;
    }
    formRef.value?.clearValidate?.();
  };

  /** 打开方式选择改变 */
  const handleOpenTypeChange = () => {
    if (form.openType === 'iframe') {
      form.layout = true;
      form.openTarget = '_slef';
    } else if (form.openType === 'external') {
      form.authority = '';
      form.routePath = '';
      form.component = '';
      form.active = '';
      form.layout = true;
      form.keepAlive = true;
      form.openTarget = '_blank';
    } else {
      form.openTarget = '_slef';
    }
    formRef.value?.clearValidate?.();
  };

  /** 保存编辑 */
  const save = () => {
    formRef.value?.validate?.((valid) => {
      if (!valid) {
        return;
      }
      loading.value = true;
      // 处理数据格式为后端接口需要的格式
      const meta: Record<string, any> = {
        openType: form.openType === 'component' ? void 0 : form.openType,
        routePath: form.routePath ? form.routePath : void 0,
        active: form.active ? form.active : void 0,
        layout: form.layout ? void 0 : false,
        openTarget: form.openTarget,
        keepAlive: form.keepAlive ? void 0 : false,
        props: form.parentGroup ? { group: true } : void 0
      };
      if (form.meta) {
        try {
          const obj: Record<string, any> = JSON.parse(form.meta);
          if (obj && typeof obj === 'object') {
            const menuItemProps =
              !meta.props && !obj.props
                ? void 0
                : { ...(meta.props || {}), ...(obj.props || {}) };
            Object.assign(meta, { ...obj, props: menuItemProps });
          }
        } catch (e) {
          console.error(e);
        }
      }
      const data = {
        ...form,
        parentId: form.parentId || 0,
        menuType: form.menuType === 'F' ? 1 : 0,
        hide: form.visible ? 0 : 1,
        openType: void 0,
        routePath: void 0,
        visible: void 0,
        active: void 0,
        layout: void 0,
        openTarget: void 0,
        keepAlive: void 0,
        meta: JSON.stringify(meta)
      };
      const saveOrUpdate = isUpdate.value ? updateMenu : addMenu;
      saveOrUpdate(data)
        .then((msg) => {
          loading.value = false;
          EleMessage.success({ message: msg, plain: true });
          handleCancel();
          emit('done');
        })
        .catch((e) => {
          loading.value = false;
          EleMessage.error({ message: e.message, plain: true });
        });
    });
  };

  /** 修改赋值 */
  if (props.data) {
    // 处理数据格式
    const {
      parentId,
      menuType,
      authority,
      path,
      component,
      hide,
      meta,
      children
    } = props.data;
    const metaObj: Record<string, any> = {};
    if (meta) {
      try {
        const obj = JSON.parse(meta);
        if (obj && typeof obj === 'object') {
          Object.assign(metaObj, obj);
        }
      } catch (e) {
        console.error(e);
      }
    }
    const isDirectory = !!children?.length && !component && !authority;
    const isExternal = metaObj.openType === 'external' || isExternalLink(path);
    const isInner = metaObj.openType === 'iframe' || isExternalLink(component);
    const metaStr = JSON.stringify({
      ...metaObj,
      openType: void 0,
      routePath: void 0,
      active: void 0,
      layout: void 0,
      openTarget: void 0,
      keepAlive: void 0,
      props: metaObj.props
        ? { ...metaObj.props, pathTarget: void 0, group: void 0 }
        : void 0
    });
    const data: Menu = {
      ...props.data,
      parentId: parentId === 0 ? void 0 : parentId,
      menuType: menuType === 1 ? 'F' : isDirectory ? 'M' : 'C',
      openType: isExternal ? 'external' : isInner ? 'iframe' : 'component',
      routePath: metaObj.routePath || '',
      visible: hide === 1 ? false : true,
      active: metaObj.active || '',
      layout: metaObj.layout !== false,
      openTarget:
        metaObj.openTarget ||
        metaObj.props?.pathTarget ||
        (isExternal ? '_blank' : '_slef'),
      keepAlive: metaObj.keepAlive !== false,
      parentGroup: !!metaObj.props?.group,
      meta: metaStr === '{}' || metaStr === '{"props":{}}' ? '' : metaStr
    };
    assignFields(data);
    isUpdate.value = true;
  }
</script>
