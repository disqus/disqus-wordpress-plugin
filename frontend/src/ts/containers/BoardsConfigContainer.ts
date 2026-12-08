import * as ReactRedux from 'react-redux';
import BoardsConfigForm from '../components/BoardsConfigForm';
import mapDispatchToProps from './mapDispatchToProps';
import mapStateToProps from './mapStateToProps';

const BoardsConfigContainer = ReactRedux.connect(
    mapStateToProps,
    mapDispatchToProps,
)(BoardsConfigForm);

export default BoardsConfigContainer;
