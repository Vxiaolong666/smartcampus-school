<template>
  <ele-card bordered>
    <template #header>
      <span>useModal 函数式操作弹窗</span>
      <el-badge
        value="New"
        style="display: inline-flex; font-weight: normal; margin: -2px 0 0 4px"
      />
    </template>
    <div>
      useModal 可直接传递页面路径纯 js
      方法打开弹窗，并且对上下文、生命周期都做了完美处理。
    </div>
    <div style="margin-top: 12px">
      <el-button class="ele-btn-icon" @click="openDialog">打开弹窗</el-button>
      <el-button class="ele-btn-icon" @click="openDialog2">打开抽屉</el-button>
      <el-button class="ele-btn-icon" @click="openDialog3">
        打开无遮罩层弹窗
      </el-button>
    </div>
    <div style="margin-top: 16px">
      <el-button class="ele-btn-icon" @click="openDialog4">
        传递数据及监听保存成功事件
      </el-button>
    </div>
    <div style="margin-top: 16px">
      <el-button class="ele-btn-icon" @click="openDialog5">
        页面关闭后仍然保持弹窗打开
      </el-button>
    </div>
    <div style="margin-top: 16px">
      <el-button class="ele-btn-icon" @click="openDialog6">
        自定义弹窗的顶栏、底栏
      </el-button>
    </div>
    <div style="margin-top: 36px">
      人员选择器、文件选择器、地图位置选择器、图片查看器等类弹窗组件都可以使用
      useModal 实现纯 js 打开。
    </div>
    <div style="margin-top: 16px">
      <el-button class="ele-btn-icon" @click="openDialog7">
        打开人员选择器
      </el-button>
      <el-button class="ele-btn-icon" @click="openDialog8">
        打开文件选择器
      </el-button>
    </div>
    <div style="margin-top: 16px">
      <el-button class="ele-btn-icon" @click="openDialog9">
        打开地图位置选择器
      </el-button>
      <el-button class="ele-btn-icon" @click="openDialog10">
        打开图片查看器
      </el-button>
    </div>
    <div style="margin-top: 16px">
      <el-button class="ele-btn-icon" @click="openDialog11">
        打开漫游引导
      </el-button>
      <el-button class="ele-btn-icon" @click="openDialog12">
        打开气泡弹框
      </el-button>
    </div>
  </ele-card>
</template>

<script lang="ts" setup>
  import { useModal, EleMessage } from 'ele-admin-plus';
  //import 'ele-admin-plus/es/ele-popover/style';

  const { openModal, removeAllModal } = useModal();

  /** 打开弹窗 */
  const openDialog = () => {
    openModal({
      asyncComponent: () => import('./demo-form.vue'),
      props: { title: '添加用户', width: 400, customFooter: true, form: true }
    });
  };

  /** 打开抽屉 */
  const openDialog2 = () => {
    openModal({
      type: 'drawer',
      asyncComponent: () => import('./demo-form.vue'),
      props: { title: '添加用户', size: 400, customFooter: true, form: true }
    });
  };

  /** 打开无遮罩层弹窗 */
  const openDialog3 = () => {
    openModal({
      asyncComponent: () => import('./demo-form.vue'),
      props: { title: '添加用户', width: 400, multiple: true }
    });
  };

  /** 传递数据及监听保存成功事件 */
  const openDialog4 = () => {
    const row = {
      nickname: '管理员',
      sex: '男',
      phone: '12345678901',
      email: 'admin@eleadmin.com',
      introduction: '这家伙很懒，什么都不说~'
    };
    openModal({
      asyncComponent: () => import('./demo-form.vue'),
      props: { title: '修改用户', width: 400, multiple: true },
      componentProps: {
        data: row,
        onDone: () => {
          EleMessage.success({ message: '监听到保存成功事件', plain: true });
        }
      }
    });
  };

  /** 页面关闭后仍然保持弹窗打开 */
  const openDialog5 = () => {
    openModal({
      asyncComponent: () => import('./demo-form.vue'),
      props: { title: '添加用户', width: 400, multiple: true },
      keepAlive: true
    });
  };

  /** 自定义弹窗的顶栏、底栏 */
  const openDialog6 = () => {
    const row = {
      nickname: '管理员',
      sex: '男',
      phone: '12345678901',
      email: 'admin@eleadmin.com',
      introduction: '这家伙很懒，什么都不说~'
    };
    openModal({
      custom: true,
      asyncComponent: () => import('./demo-form-modal.vue'),
      asyncComponentOptions: { delay: 0 },
      props: { maxable: true },
      componentProps: {
        data: row,
        onDone: () => {
          EleMessage.success({ message: '监听到保存成功事件', plain: true });
        }
      }
    });
  };

  /** 打开人员选择器 */
  const openDialog7 = () => {
    openModal({
      custom: true,
      asyncComponent: () => import('@/components/UserSelect/index.vue'),
      componentProps: ({ modalProps }) => ({
        multiple: true,
        viewType: 'picker',
        visible: modalProps.value.modelValue,
        'onUpdate:visible': modalProps.value['onUpdate:modelValue'],
        onSelect: (data) => {
          console.log(data);
          EleMessage.success(`选中了 ${data?.length} 条数据已打印在控制台`);
        }
      })
    });
  };

  /** 打开文件选择器 */
  const openDialog8 = () => {
    openModal({
      custom: true,
      asyncComponent: () => import('@/components/FilePicker/index.vue'),
      componentProps: ({ modalProps, closeModal }) => ({
        modelValue: modalProps.value.modelValue,
        'onUpdate:modelValue': modalProps.value['onUpdate:modelValue'],
        onDone: (data) => {
          console.log(data);
          EleMessage.success(`选中了 ${data?.length} 个文件已打印在控制台`);
          closeModal();
        }
      })
    });
  };

  /** 打开地图位置选择器 */
  const openDialog9 = () => {
    openModal({
      custom: true,
      component: 'ele-map-picker',
      componentProps: ({ modalProps, closeModal }) => ({
        mode: 'lnglat',
        returnRegions: true,
        height: '100%',
        modalProps: { height: '500px', bodyStyle: { height: '100%' } },
        modelValue: modalProps.value.modelValue,
        'onUpdate:modelValue': modalProps.value['onUpdate:modelValue'],
        onDone: (data) => {
          console.log(data);
          EleMessage.success('选中位置已打印在控制台');
          closeModal();
        }
      })
    });
  };

  /** 打开图片查看器 */
  const openDialog10 = () => {
    const images = [
      'https://cdn.eleadmin.com/20200610/RZ8FQmZfHkcffMlTBCJllBFjEhEsObVo.jpg',
      'https://cdn.eleadmin.com/20200610/WLXm7gp1EbLDtvVQgkeQeyq5OtDm00Jd.jpg',
      'https://cdn.eleadmin.com/20200610/4Z0QR2L0J1XStxBh99jVJ8qLfsGsOgjU.jpg',
      'https://cdn.eleadmin.com/20200610/ttkIjNPlVDuv4lUTvRX8GIlM2QqSe0jg.jpg',
      'https://cdn.eleadmin.com/20200610/fAenQ8nvRjL7x0i0jEfuDBZHvJfHf3v6.jpg',
      'https://cdn.eleadmin.com/20200610/LrCTN2j94lo9N7wEql7cBr1Ux4rHMvmZ.jpg',
      'https://cdn.eleadmin.com/20200610/yeKvhT20lMU0f1T3Y743UlGEOLLnZSnp.jpg',
      'https://cdn.eleadmin.com/20200610/CyrCNmTJfv7D6GFAg39bjT3eRkkRm5dI.jpg'
    ];
    openModal({
      custom: true,
      component: 'ele-image-viewer',
      componentProps: ({ modalProps }) => ({
        urlList: images,
        infinite: false,
        modelValue: modalProps.value.modelValue,
        'onUpdate:modelValue': modalProps.value['onUpdate:modelValue']
      })
    });
  };

  /** 打开漫游引导 */
  const openDialog11 = () => {
    const steps = [
      {
        target: () => document.querySelector('.ele-admin-header'),
        title: '这里是顶栏区域',
        description: '顶栏区域一般用于放置登录用户信息, 系统操作按钮等.'
      },
      {
        target: () =>
          document.querySelector('.ele-admin-header .el-avatar')?.parentElement
            ?.parentElement?.parentElement,
        title: '这里是登录用户信息区域',
        description:
          '登录用户的头像、昵称等会显示在这里，还有下拉选项修改密码、退出登录等.'
      },
      {
        target: () =>
          document.querySelector('.ele-dark-switch+.ele-admin-tool'),
        title: '这里是主题设置',
        description: '点击这里可以打开主题抽屉, 切换系统风格, 布局, 主题等.'
      }
    ];
    openModal({
      custom: true,
      component: 'ele-tour',
      componentProps: ({ modalProps }) => ({
        steps: steps,
        modelValue:
          modalProps.value.modelValue == null ||
          modalProps.value.modelValue === false
            ? null
            : modalProps.value.modelValue === true
              ? 0
              : Number(modalProps.value.modelValue),
        'onUpdate:modelValue': modalProps.value['onUpdate:modelValue']
      })
    });
  };

  /** 打开气泡弹框 */
  const openDialog12 = (e: MouseEvent) => {
    removeAllModal(true);
    openModal({
      custom: true,
      component: 'ele-popover',
      //asyncComponent: () => import('ele-admin-plus/es/ele-popover/index.vue'),
      componentProps: ({ modalProps }) => ({
        width: 180,
        title: '我是标题',
        content: '我是内容',
        placement: 'top',
        popperOptions: { strategy: 'fixed' },
        trigger: 'click',
        virtualTriggering: true,
        virtualRef: e.currentTarget,
        visible: modalProps.value.modelValue,
        'onUpdate:visible': modalProps.value['onUpdate:modelValue'],
        onAfterLeave: modalProps.value['onClosed']
      })
    });
  };
</script>
